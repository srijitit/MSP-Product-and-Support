import { Platform } from "react-native";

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

const request = async <T>(endpoint: string): Promise<T> => {
  const url = `${API_BASE_URL.replace(/\/$/, "")}/${endpoint.replace(/^\//, "")}`;

  const response = await fetch(url, {
    method: "GET",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
    },
  });

  if (!response.ok) {
    throw new Error(`Request failed: ${response.status}`);
  }

  return (await response.json()) as T;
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

export type MenuProduct = {
  id: number;
  name: string;
  name_bengali?: string;
  description?: string;
  description_bengali?: string;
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

        return {
          id: getNumberValue(product, ["id", "product_id", "food_id", "menu_id"]),
          name: productName,
          name_bengali: bengaliProductName || undefined,
          description: description || "Fresh and tasty",
          description_bengali: bengaliDescription || undefined,
          price: getNumberValue(product, ["price", "amount", "unit_price", "total_price"]),
          image: imageValue || "",
          rating: getNumberValue(product, ["rating", "avg_rating"], 4.5),
          category_id: getNumberValue(product, ["category_id", "categoryId", "type_id"], 0),
          category_name: categoryName || undefined,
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
