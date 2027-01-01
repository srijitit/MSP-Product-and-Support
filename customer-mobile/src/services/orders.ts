import { Platform } from "react-native";
import type { FoodItem } from "../context/CartContext";

const API_BASE_URL =
  process.env.EXPO_PUBLIC_API_URL ??
  (Platform.OS === "android"
    ? "http://10.0.2.2:8000/api"
    : "http://localhost:8000/api");

type CreateOrderInput = {
  customerName: string;
  customerEmail?: string;
  phone?: string;
  address: string;
  landmark?: string;
  items: FoodItem[];
  paymentMode: "cash_on_delivery" | "upi";
  idempotencyKey: string;
};

export type CreatedOrderItem = {
  name: string;
  quantity: number;
  price: number;
  total?: number;
  gstApplicable?: boolean;
  gstRate?: number;
  customizationSummary?: string;
  specialInstructions?: string;
};

export type CreatedOrder = {
  id: number;
  status: "pending" | "pending_payment_verification" | "preparing" | "out_for_delivery" | "delivered" | "cancelled" | "canceled";
  total: number;
  customerName?: string;
  phone?: string;
  deliveryAddress?: string;
  paymentMode?: string;
  paymentStatus?: "not_required" | "awaiting_verification" | "verified";
  upiPaymentUri?: string;
  upiPayeeName?: string;
  upiId?: string;
  paymentConfirmationToken?: string;
  utr?: string | null;
  paymentClaimedAt?: string;
  deliveryFee?: number;
  items?: CreatedOrderItem[];
  estimatedTime?: string;
  createdAt?: string;
};

const getStringValue = (...values: unknown[]): string => {
  for (const value of values) {
    if (typeof value === "string" && value.trim()) {
      return value.trim();
    }

    if (typeof value === "number" && Number.isFinite(value)) {
      return String(value);
    }
  }

  return "";
};

const getRecordString = (
  record: Record<string, unknown>,
  keys: string[]
): string =>
  getStringValue(...keys.map((key) => record[key]));

const normalizeOrderStatus = (value: unknown): CreatedOrder["status"] => {
  if (value === "pending_payment_verification") return value;
  if (value === "pending") return "pending";
  if (value === "out_for_delivery") return "out_for_delivery";
  if (value === "cancelled" || value === "canceled") return "cancelled";
  if (value === "delivered" || value === "completed") return "delivered";
  return "preparing";
};

const getCustomizationSummary = (value: unknown): string | undefined => {
  if (!value || typeof value !== "object" || Array.isArray(value)) return undefined;
  const record = value as Record<string, unknown>;
  const summary: string[] = [];
  const variant =
    record.variant && typeof record.variant === "object"
      ? (record.variant as Record<string, unknown>)
      : null;
  const variantName = variant ? getRecordString(variant, ["name"]) : "";
  if (variantName) summary.push(variantName);

  if (Array.isArray(record.add_ons)) {
    summary.push(
      ...record.add_ons.flatMap((addon) =>
        addon && typeof addon === "object" && !Array.isArray(addon)
          ? [getRecordString(addon as Record<string, unknown>, ["name"])].filter(Boolean)
          : []
      )
    );
  }

  if (Array.isArray(record.customizations)) {
    summary.push(
      ...record.customizations.flatMap((choice) => {
        if (!choice || typeof choice !== "object" || Array.isArray(choice)) return [];
        const customization = choice as Record<string, unknown>;
        const option =
          customization.option && typeof customization.option === "object"
            ? (customization.option as Record<string, unknown>)
            : {};
        const groupName = getRecordString(customization, ["name"]);
        const optionName = getRecordString(option, ["name"]);
        return [groupName && optionName ? `${groupName}: ${optionName}` : optionName].filter(Boolean);
      })
    );
  }

  return summary.length ? summary.join(" · ") : undefined;
};

const normalizeOrderPayload = (payload: unknown, expectedId?: number): CreatedOrder | null => {
  if (!payload || typeof payload !== "object") {
    return null;
  }

  const record = payload as Record<string, unknown>;
  const possibleCandidates: (Record<string, unknown> | undefined)[] = [
    record.order as Record<string, unknown> | undefined,
    record.data as Record<string, unknown> | undefined,
    record.result as Record<string, unknown> | undefined,
    record.orderData as Record<string, unknown> | undefined,
    record.order_data as Record<string, unknown> | undefined,
    record.details as Record<string, unknown> | undefined,
    record.latestOrder as Record<string, unknown> | undefined,
    record.latest_order as Record<string, unknown> | undefined,
    Array.isArray(record.orders) ? (record.orders[0] as Record<string, unknown> | undefined) : undefined,
  ];

  const candidate = possibleCandidates.find((entry): entry is Record<string, unknown> => Boolean(entry)) ?? record;

  if (!candidate || typeof candidate !== "object") {
    return null;
  }

  const order = candidate as Record<string, unknown>;
  const id = Number(order.id ?? 0);

  if (expectedId && id && id !== expectedId) {
    return null;
  }

  if (!id) {
    return null;
  }

  const estimatedTime = getStringValue(
    order.estimated_time,
    order.estimatedTime,
    order.preparation_time,
    order.preparationTime,
    order.estimated_time_minutes,
    order.estimatedTimeMinutes,
    order.estimated_minutes,
    order.estimatedMinutes,
    order.eta,
    order.estimated_delivery_time,
    order.estimatedDeliveryTime,
    order.delivery_time,
    order.deliveryTime,
    order.delivery_eta,
    order.deliveryEta,
    order.time_remaining,
    order.timeRemaining,
    order.minutes_remaining,
    order.minutesRemaining,
    order.eta_minutes,
    order.etaMinutes
  );

  const createdAt = getStringValue(
    order.created_at,
    order.createdAt,
    order.created_time,
    order.createdTime,
    order.ordered_at,
    order.orderedAt,
    order.order_time,
    order.orderTime,
    order.updated_at,
    order.updatedAt,
    order.scheduled_at,
    order.scheduledAt,
    order.time,
    order.datetime,
    order.date,
    order.order_date,
    order.orderDate
  );
  const rawItems = Array.isArray(order.items) ? order.items : [];
  const items: CreatedOrderItem[] = rawItems.flatMap((item) => {
    if (!item || typeof item !== "object" || Array.isArray(item)) return [];
    const itemRecord = item as Record<string, unknown>;
    const menu =
      itemRecord.menu && typeof itemRecord.menu === "object"
        ? (itemRecord.menu as Record<string, unknown>)
        : {};
    const gstApplicable = itemRecord.gst_applicable ?? menu.gst_applicable;
    const gstRate = itemRecord.gst_rate ?? menu.gst_rate;
    const quantity = Number(itemRecord.quantity ?? 0);
    const price = Number(itemRecord.price ?? 0);
    const total = Number(itemRecord.total ?? itemRecord.line_total);
    const name = getRecordString(itemRecord, ["name", "item_name"]) ||
      getRecordString(menu, ["name", "name_en", "name_bengali"]);

    if (!name || !Number.isFinite(quantity) || quantity < 1 || !Number.isFinite(price)) {
      return [];
    }

    return [{
      name,
      quantity,
      price,
      total: Number.isFinite(total) ? total : undefined,
      gstApplicable:
        typeof gstApplicable === "boolean"
          ? gstApplicable
          : undefined,
      gstRate: gstRate !== null && gstRate !== undefined && Number.isFinite(Number(gstRate))
        ? Number(gstRate)
        : undefined,
      customizationSummary: getCustomizationSummary(itemRecord.customizations),
      specialInstructions:
        getStringValue(itemRecord.special_instructions, itemRecord.specialInstructions) ||
        undefined,
    }];
  });

  return {
    id,
    total: Number(order.total ?? order.total_amount ?? 0),
    status: normalizeOrderStatus(order.status),
    customerName: getStringValue(order.customer_name, order.customerName) || undefined,
    phone: getStringValue(order.phone) || undefined,
    deliveryAddress:
      getStringValue(order.delivery_address, order.deliveryAddress) || undefined,
    paymentMode: getRecordString(order, ["payment_mode", "paymentMode"]) ||
      "cash_on_delivery",
    paymentStatus:
      order.payment_status === "verified" ||
      order.payment_status === "awaiting_verification"
        ? order.payment_status
        : "not_required",
    upiPaymentUri: getStringValue(order.upi_payment_uri, order.upiPaymentUri) || undefined,
    upiPayeeName: getStringValue(order.upi_payee_name, order.upiPayeeName) || undefined,
    upiId: getStringValue(order.upi_id, order.upiId) || undefined,
    paymentConfirmationToken:
      getStringValue(order.payment_confirmation_token, order.paymentConfirmationToken) ||
      undefined,
    utr:
      typeof order.utr === "string" && order.utr.trim()
        ? order.utr.trim()
        : null,
    paymentClaimedAt:
      getStringValue(order.payment_claimed_at, order.paymentClaimedAt) || undefined,
    deliveryFee: Number.isFinite(Number(order.delivery_fee))
      ? Number(order.delivery_fee)
      : undefined,
    items,
    estimatedTime: estimatedTime || undefined,
    createdAt: createdAt || undefined,
  };
};

export async function fetchOrderById(orderId: number): Promise<CreatedOrder | null> {
  const baseUrl = API_BASE_URL.replace(/\/$/, "");
  const endpoints = [
    `${baseUrl}/orders/${orderId}`,
    `${baseUrl}/orders/latest`,
    `${baseUrl}/orders?limit=1`,
  ];

  for (const endpoint of endpoints) {
    try {
      const response = await fetch(endpoint, {
        headers: {
          Accept: "application/json",
        },
      });

      if (!response.ok) {
        continue;
      }

      const payload = await response.json();
      const normalized = normalizeOrderPayload(payload, orderId);

      if (normalized) {
        return normalized;
      }
    } catch {
      continue;
    }
  }

  return null;
}

export async function fetchLatestOrder(): Promise<CreatedOrder | null> {
  const baseUrl = API_BASE_URL.replace(/\/$/, "");
  const endpoints = [`${baseUrl}/orders`, `${baseUrl}/orders?limit=10`, `${baseUrl}/orders/latest`];

  for (const endpoint of endpoints) {
    try {
      const response = await fetch(endpoint, {
        headers: {
          Accept: "application/json",
        },
      });

      if (!response.ok) {
        continue;
      }

      const payload = await response.json();
      const data = Array.isArray(payload)
        ? payload
        : Array.isArray((payload as Record<string, unknown>)?.data)
          ? ((payload as Record<string, unknown>).data as unknown[])
          : Array.isArray((payload as Record<string, unknown>)?.orders)
            ? ((payload as Record<string, unknown>).orders as unknown[])
            : [];

      const newest = data
        .map((item) => normalizeOrderPayload(item))
        .filter((item): item is CreatedOrder => Boolean(item))
        .sort((a, b) => b.id - a.id)[0];

      if (newest) {
        return newest;
      }

      const direct = normalizeOrderPayload(payload);
      if (direct) {
        return direct;
      }
    } catch {
      continue;
    }
  }

  return null;
}

export async function fetchOrderHistory(limit = 20): Promise<CreatedOrder[]> {
  const baseUrl = API_BASE_URL.replace(/\/$/, "");
  const endpoints = [`${baseUrl}/orders?limit=${limit}`, `${baseUrl}/orders`, `${baseUrl}/orders/latest`];

  for (const endpoint of endpoints) {
    try {
      const response = await fetch(endpoint, {
        headers: {
          Accept: "application/json",
        },
      });

      if (!response.ok) {
        continue;
      }

      const payload = await response.json();
      const data = Array.isArray(payload)
        ? payload
        : Array.isArray((payload as Record<string, unknown>)?.data)
          ? ((payload as Record<string, unknown>).data as unknown[])
          : Array.isArray((payload as Record<string, unknown>)?.orders)
            ? ((payload as Record<string, unknown>).orders as unknown[])
            : [];

      const orders = data
        .map((item) => normalizeOrderPayload(item))
        .filter((item): item is CreatedOrder => Boolean(item))
        .sort((a, b) => b.id - a.id);

      if (orders.length) {
        return orders;
      }

      const direct = normalizeOrderPayload(payload);
      if (direct) {
        return [direct];
      }
    } catch {
      continue;
    }
  }

  return [];
}

export async function createCustomerOrder(input: CreateOrderInput): Promise<CreatedOrder> {
  const url = `${API_BASE_URL.replace(/\/$/, "")}/orders`;
  const response = await fetch(url, {
    method: "POST",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      "Idempotency-Key": input.idempotencyKey,
    },
    body: JSON.stringify({
      customer_name: input.customerName,
      customer_email: input.customerEmail ?? "",
      phone: input.phone ?? "",
      delivery_address: input.address,
      landmark: input.landmark ?? "",
      payment_mode: input.paymentMode,
      items: input.items.map((item) => ({
        menu_id: item.id,
        quantity: item.quantity,
        variant_id: item.configuration?.variant.id,
        add_on_ids: item.configuration?.addOns.map((addOn) => addOn.id) ?? [],
        customizations: item.configuration?.customizations.map((customization) => ({
          id: customization.id,
          option_id: customization.option.id,
        })) ?? [],
        special_instructions: item.notes ?? "",
      })),
    }),
  });

  const contentType = response.headers.get("content-type") ?? "";
  const responseText = await response.text();
  let data: Record<string, unknown> = {};

  try {
    data = JSON.parse(responseText) as Record<string, unknown>;
  } catch {
    if (!contentType.includes("application/json")) {
      throw new Error("The order endpoint did not return JSON. Check the Laravel /orders route.");
    }
  }

  if (!response.ok) {
    const validationErrors = data.errors;
    const validationMessage =
      validationErrors && typeof validationErrors === "object"
        ? Object.values(validationErrors as Record<string, unknown>)
            .flatMap((value) => (Array.isArray(value) ? value : [value]))
            .filter((value): value is string => typeof value === "string")
            .join(" ")
        : "";

    throw new Error(
      validationMessage || String(data.message ?? data.error ?? "Unable to place order.")
    );
  }

  const normalized = normalizeOrderPayload(data);

  if (!normalized) {
    throw new Error("The order was not created: the API response did not include an order ID.");
  }

  return normalized;
}

export async function submitUpiPaymentClaim(
  orderId: number,
  paymentConfirmationToken: string,
  utr: string
): Promise<{
  paymentStatus: "awaiting_verification";
  utr: string | null;
  paymentClaimedAt?: string;
}> {
  const response = await fetch(
    `${API_BASE_URL.replace(/\/$/, "")}/orders/${orderId}/upi-claim`,
    {
      method: "POST",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        payment_confirmation_token: paymentConfirmationToken,
        utr: utr || null,
      }),
    }
  );
  const payload = (await response.json().catch(() => ({}))) as Record<string, unknown>;

  if (!response.ok) {
    const validationErrors = payload.errors;
    const validationMessage =
      validationErrors && typeof validationErrors === "object"
        ? Object.values(validationErrors as Record<string, unknown>)
            .flatMap((value) => (Array.isArray(value) ? value : [value]))
            .filter((value): value is string => typeof value === "string")
            .join(" ")
        : "";
    throw new Error(
      validationMessage ||
        String(payload.message ?? "Unable to submit your payment confirmation.")
    );
  }

  return {
    paymentStatus: "awaiting_verification",
    utr: typeof payload.utr === "string" ? payload.utr : null,
    paymentClaimedAt:
      typeof payload.payment_claimed_at === "string"
        ? payload.payment_claimed_at
        : undefined,
  };
}
