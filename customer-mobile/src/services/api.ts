import { Platform } from "react-native";
import {
  sanitizeDisplayPhone,
  sanitizeIndianPhone,
} from "./support-phone";
import {
  DEFAULT_WHATSAPP_ORDER_GREETING,
  DEFAULT_WHATSAPP_SUPPORT_GREETING,
  sanitizeWhatsAppNumber,
} from "./whatsapp";

export const API_BASE_URL =
  process.env.EXPO_PUBLIC_API_URL ??
  (Platform.OS === "android"
    ? "http://10.0.2.2:8000/api"
    : "http://localhost:8000/api");

type ApiPayload = Record<string, unknown> | unknown[] | null;

const preferredArrayKeys = [
  "data",
  "items",
  "result",
  "categories",
  "products",
  "foods",
  "menu",
  "menus",
  "food_items",
  "menu_items",
  "dishes",
  "products_data",
  "category",
  "product",
  "food",
  "dish",
  "records",
  "rows",
  "list",
];

const findFirstArray = (value: unknown): unknown[] => {
  if (Array.isArray(value)) return value;

  if (!value || typeof value !== "object") return [];

  const record = value as Record<string, unknown>;

  for (const key of preferredArrayKeys) {
    if (Array.isArray(record[key])) {
      return record[key] as unknown[];
    }
  }

  for (const nestedValue of Object.values(record)) {
    const result = findFirstArray(nestedValue);
    if (result.length > 0) {
      return result;
    }
  }

  return [];
};

const normalizeArray = (payload: ApiPayload, key?: string) => {
  if (Array.isArray(payload)) return payload;

  if (!payload || typeof payload !== "object") return [];

  const record = payload as Record<string, unknown>;

  if (key && Array.isArray(record[key])) return record[key] as unknown[];

  const directMatch = [
    key,
    ...preferredArrayKeys,
  ]
    .map((target) => (target && Array.isArray(record[target]) ? record[target] : null))
    .find(Boolean);

  if (directMatch) return directMatch as unknown[];

  return findFirstArray(record);
};

const getStringValue = (record: Record<string, unknown>, keys: string[], fallback = ""): string => {
  for (const key of keys) {
    const value = record[key];
    if (typeof value === "string" && value.trim()) return value;
    if (typeof value === "number" || typeof value === "boolean") return String(value);
  }

  return fallback;
};

const getNumberValue = (record: Record<string, unknown>, keys: string[], fallback = 0): number => {
  for (const key of keys) {
    const value = record[key];
    if (typeof value === "number") return value;
    if (typeof value === "string" && value.trim() !== "") {
      const parsed = Number(value);
      if (!Number.isNaN(parsed)) return parsed;
    }
  }

  return fallback;
};

const getBooleanValue = (
  record: Record<string, unknown>,
  keys: string[],
  fallback = false
): boolean => {
  for (const key of keys) {
    const value = record[key];
    if (typeof value === "boolean") return value;
    if (typeof value === "number") return value !== 0;
    if (typeof value === "string") {
      if (["true", "1", "yes", "on"].includes(value.toLowerCase())) return true;
      if (["false", "0", "no", "off"].includes(value.toLowerCase())) return false;
    }
  }

  return fallback;
};

const requestWithFallbacks = async <T>(candidates: string[]): Promise<T> => {
  let lastError: unknown;

  for (const endpoint of candidates) {
    try {
      const payload = await request<T>(endpoint);
      if (payload && typeof payload === "object") {
        return payload;
      }
    } catch (error) {
      lastError = error;
    }
  }

  throw lastError ?? new Error("All API candidates failed");
};

const buildFullUrl = (value: string): string => {
  if (!value) return "";
  if (value.startsWith("http://") || value.startsWith("https://")) return value;

  const base = API_BASE_URL.replace(/\/api$/, "");

  if (value.startsWith("/")) return `${base}${value}`;
  if (value.startsWith("storage/")) return `${base}/${value}`;
  if (value.startsWith("images/")) return `${base}/${value}`;

  return value;
};

const request = async <T>(
  endpoint: string,
  cache?: RequestCache
): Promise<T> => {
  const url = `${API_BASE_URL.replace(/\/$/, "")}/${endpoint.replace(/^\//, "")}`;

  const response = await fetch(url, {
    method: "GET",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
    },
    cache,
  });

  if (!response.ok) {
    throw new Error(`Request failed: ${response.status}`);
  }

  return (await response.json()) as T;
};

export type BrandSettings = {
  name: string;
  tagline: string;
  announcement: string;
  bannerUrl: string;
  supportPhone: string | null;
  displayPhone: string | null;
  supportEmail: string | null;
  invoiceFooterNote: string;
  gstin: string | null;
  whatsappNumber: string | null;
  whatsappSupportGreeting: string;
  whatsappOrderGreeting: string;
  upiEnabled: boolean;
  codEnabled: boolean;
  codMaxOrderAmount: number;
};

export const fetchBrandSettings = async (): Promise<BrandSettings> => {
  const payload = await request<ApiPayload>("/brand-settings", "no-store");
  const record =
    payload && typeof payload === "object" && !Array.isArray(payload)
      ? (payload as Record<string, unknown>)
      : {};
  const settings =
    record.data && typeof record.data === "object" && !Array.isArray(record.data)
      ? (record.data as Record<string, unknown>)
      : record;

  const supportPhone = sanitizeIndianPhone(
    getStringValue(settings, ["support_phone"], "")
  );
  const configuredDisplayPhone = getStringValue(settings, ["display_phone"], "");
  const supportEmail = getStringValue(settings, ["support_email"], "");

  return {
    name: getStringValue(settings, ["name", "brand_name"], "MSP PRODUCTS & PUBLISHING"),
    tagline: getStringValue(settings, ["tagline"], "Come, Ask, Order and Celebrate"),
    announcement: getStringValue(
      settings,
      ["active_announcement_text", "announcement"],
      ""
    ),
    bannerUrl: buildFullUrl(
      getStringValue(
        settings,
        ["banner_image_url", "banner_url", "banner"],
        ""
      )
    ),
    supportPhone,
    displayPhone: supportPhone
      ? sanitizeDisplayPhone(configuredDisplayPhone, supportPhone)
      : null,
    supportEmail: /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(supportEmail)
      ? supportEmail
      : null,
    invoiceFooterNote: getStringValue(settings, ["invoice_footer_note"], ""),
    gstin: getStringValue(settings, ["business_gstin"], "") || null,
    whatsappNumber: sanitizeWhatsAppNumber(
      getStringValue(settings, ["whatsapp_number"], "")
    ),
    whatsappSupportGreeting: getStringValue(
      settings,
      ["whatsapp_support_greeting"],
      DEFAULT_WHATSAPP_SUPPORT_GREETING
    ),
    whatsappOrderGreeting: getStringValue(
      settings,
      ["whatsapp_order_greeting"],
      DEFAULT_WHATSAPP_ORDER_GREETING
    ),
    upiEnabled: getBooleanValue(settings, ["upi_enabled"]),
    codEnabled: getBooleanValue(settings, ["cod_enabled"], true),
    codMaxOrderAmount: getNumberValue(settings, ["cod_max_order_amount"], 1000),
  };
};

export type CategoryItem = {
  id: number;
  name: string;
  icon?: string;
};

export type MenuVariant = {
  id: string;
  name: string;
  price: number;
  priceIsAdjustment?: boolean;
};

export type MenuAddOn = {
  id: string;
  name: string;
  price: number;
};

export type MenuCustomizationOption = {
  id: string;
  label_en: string;
  label_bn?: string;
  price: number;
};

export type MenuCustomization = {
  id: string;
  label_en: string;
  label_bn?: string;
  options: MenuCustomizationOption[];
};

export type DietaryType = "veg" | "non_veg" | "both" | "unknown";

export type MenuProduct = {
  id: number;
  name: string;
  name_en?: string;
  name_bengali?: string;
  description?: string;
  description_bengali?: string;
  dietary_type: DietaryType;
  is_available: boolean;
  gst_applicable: boolean;
  customizations: MenuCustomization[];
  serving_size: "single_plate" | "family_pack" | "per_item";
  serving_capacity?: number;
  price: number | string;
  image?: string;
  rating?: number | string;
  category_id?: number;
  category_name?: string;
  variants?: MenuVariant[];
  addOns?: MenuAddOn[];
};

const normalizeMenuVariants = (value: unknown): MenuVariant[] => {
  if (!Array.isArray(value)) return [];

  return value
    .filter(
      (item): item is Record<string, unknown> =>
        Boolean(item) && typeof item === "object"
    )
    .map((variant) => {
      const name = getStringValue(variant, [
        "name",
        "title",
        "label",
        "portion",
        "size",
      ]);
      const adjustment = getNumberValue(
        variant,
        ["price_adjustment", "additional_price", "extra_price"],
        Number.NaN
      );

      return {
        id: getStringValue(
          variant,
          ["id", "variant_id", "code"],
          name
        ),
        name,
        price: Number.isNaN(adjustment)
          ? getNumberValue(variant, [
              "price",
              "variant_price",
              "full_price",
              "amount",
            ])
          : adjustment,
        priceIsAdjustment: !Number.isNaN(adjustment),
      };
    })
    .filter((variant) => variant.name.trim() !== "");
};

const normalizeMenuAddOns = (value: unknown): MenuAddOn[] => {
  if (!Array.isArray(value)) return [];

  return value
    .filter(
      (item): item is Record<string, unknown> =>
        Boolean(item) && typeof item === "object"
    )
    .map((addOn) => {
      const name = getStringValue(addOn, ["name", "title", "label"]);

      return {
        id: getStringValue(
          addOn,
          ["id", "addon_id", "add_on_id", "code"],
          name
        ),
        name,
        price: getNumberValue(addOn, [
          "price",
          "additional_price",
          "extra_price",
          "amount",
        ]),
      };

    })
    .filter((addOn) => addOn.name.trim() !== "");
};

const normalizeMenuCustomizations = (value: unknown): MenuCustomization[] => {
  if (!Array.isArray(value)) return [];

  return value
    .filter(
      (item): item is Record<string, unknown> =>
        Boolean(item) && typeof item === "object"
    )
    .map((customization) => {
      const options = Array.isArray(customization.options)
        ? customization.options
            .filter(
              (option): option is Record<string, unknown> =>
                Boolean(option) && typeof option === "object"
            )
            .map((option) => ({
              id: getStringValue(option, ["id", "value", "code"]),
              label_en: getStringValue(option, ["label_en", "name", "label"]),
              label_bn:
                getStringValue(option, ["label_bn", "name_bn", "bengali_name"]) ||
                undefined,
              price: getNumberValue(option, ["price", "additional_price"], 0),
            }))
            .filter((option) => option.id && option.label_en)
        : [];

      return {
        id: getStringValue(customization, ["id", "key", "code"]),
        label_en: getStringValue(customization, [
          "label_en",
          "name",
          "label",
        ]),
        label_bn:
          getStringValue(customization, [
            "label_bn",
            "name_bn",
            "bengali_name",
          ]) || undefined,
        options,
      };
    })
    .filter(
      (customization) =>
        customization.id &&
        customization.label_en &&
        customization.options.length > 0
    );
};


export const fetchCategories = async (): Promise<CategoryItem[]> => {
  try {
    const payload = await requestWithFallbacks<ApiPayload>([
      "/categories",
      "/category",
      "/types",
      "/food-categories",
    ]);

    const items = normalizeArray(payload, "categories");

    return items
      .map((item) => {
        const category = item as Record<string, unknown>;
        const name = getStringValue(category, [
          "name",
          "title",
          "category_name",
          "category",
          "slug",
          "label",
        ]);

        const iconValue = getStringValue(category, [
          "icon",
          "emoji",
          "image",
          "icon_url",
          "thumbnail",
          "image_url",
          "symbol",
        ]);

        return {
          id: getNumberValue(category, ["id", "category_id"]),
          name,
          icon: iconValue || "🍽️",
        };
      })
      .filter((category) => category.name && category.name.trim() !== "") as CategoryItem[];
  } catch (error) {
    console.warn("Failed to load categories:", error);
    throw error;
  }
};

export const fetchProducts = async (): Promise<MenuProduct[]> => {
  try {
    const payload = await requestWithFallbacks<ApiPayload>([
      "/products",
      "/menu",
      "/foods",
      "/items",
      "/dishes",
      "/food-items",
      "/menu-items",
    ]);

    const items = normalizeArray(payload, "products");

    return items
      .map((item) => {
        const product = item as Record<string, unknown>;

        const imageValue = buildFullUrl(
          getStringValue(product, [
            "image",
            "image_url",
            "thumbnail",
            "photo",
            "img",
            "cover",
            "banner",
          ])
        );

        const productName = getStringValue(product, [
          "name",
          "title",
          "product_name",
          "food_name",
          "dish_name",
          "menu_name",
        ]);

        const bengaliProductName = getStringValue(product, [
          "name_bn",
          "name_bengali",
          "name_bangla",
          "bengali_name",
          "bangla_name",
          "dish_name_bn",
          "title_bn",
        ]);

        const categoryName = getStringValue(product, [
          "category_name",
          "category",
          "categoryTitle",
          "type",
          "food_type",
          "dish_type",
        ]);

        const categoryRecord =
          product.category && typeof product.category === "object"
            ? (product.category as Record<string, unknown>)
            : null;
        const normalizedCategoryName =
          categoryName ||
          (categoryRecord
            ? getStringValue(categoryRecord, ["name", "title", "category_name"])
            : "");

        const description = getStringValue(product, [
          "description",
          "short_description",
          "details",
          "summary",
          "content",
        ]);

        const bengaliDescription = getStringValue(product, [
          "description_bn",
          "description_bengali",
          "description_bangla",
          "bengali_description",
          "bangla_description",
          "details_bn",
          "short_description_bn",
        ]);
        const variants = normalizeMenuVariants(
          product.variants ??
          product.portion_variants ??
          product.portions ??
          product.sizes
        );
        const addOns = normalizeMenuAddOns(
          product.add_ons ??
          product.addons ??
          product.optional_addons ??
          product.extras
        );
        const customizations = normalizeMenuCustomizations(
          product.customizations
        );
        const dietaryType = getStringValue(
          product,
          ["dietary_type", "dietary"]
        ).toLowerCase();
        const servingSize =
          getStringValue(product, ["serving_size", "serving"], "per_item");

        return {
          id: getNumberValue(product, ["id", "product_id", "food_id", "menu_id"]),
          name: productName,
          name_en: getStringValue(product, ["name_en"], productName),
          name_bengali: bengaliProductName || undefined,
          description: description || "Fresh and tasty",
          description_bengali: bengaliDescription || undefined,
          dietary_type:
            dietaryType === "veg" ||
            dietaryType === "non_veg" ||
            dietaryType === "both"
              ? dietaryType
              : "unknown",
          is_available: getBooleanValue(
            product,
            ["is_available", "available"],
            true
          ),
          gst_applicable: getBooleanValue(
            product,
            ["gst_applicable", "gst", "has_gst"],
            false
          ),
          customizations,
          serving_size:
            servingSize === "single_plate" ||
            servingSize === "family_pack"
              ? servingSize
              : "per_item",
          serving_capacity: getNumberValue(
            product,
            ["serving_capacity", "capacity"],
            0
          ) || undefined,
          price: getNumberValue(product, ["price", "amount", "unit_price", "total_price"]),
          image: imageValue || "",
          rating: getNumberValue(product, ["rating", "avg_rating"], 4.5),
          category_id: getNumberValue(product, ["category_id", "categoryId", "type_id"], 0),
          category_name: normalizedCategoryName || undefined,
          variants,
          addOns,
        };
      })
      .filter((product) => product.name && product.name.trim() !== "") as MenuProduct[];
  } catch (error) {
    console.warn("Failed to load products:", error);
    throw error;
  }
};
