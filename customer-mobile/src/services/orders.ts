import { Platform } from "react-native";
import type { FoodItem } from "../context/CartContext";

const API_BASE_URL =
  process.env.EXPO_PUBLIC_API_URL ??
  (Platform.OS === "android"
    ? "http://10.0.2.2:8000/api"
    : "http://localhost:8000/api");

type CreateOrderInput = {
  customerName: string;
  phone?: string;
  address: string;
  landmark?: string;
  items: FoodItem[];
};

export type CreatedOrder = {
  id: number;
  status: "pending" | "preparing" | "out_for_delivery" | "delivered" | "cancelled" | "canceled";
  total: number;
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

const normalizeOrderStatus = (value: unknown): CreatedOrder["status"] => {
  if (value === "pending") return "pending";
  if (value === "out_for_delivery") return "out_for_delivery";
  if (value === "cancelled" || value === "canceled") return "cancelled";
  if (value === "delivered" || value === "completed") return "delivered";
  return "preparing";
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

  return {
    id,
    total: Number(order.total ?? order.total_amount ?? 0),
    status: normalizeOrderStatus(order.status),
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
    },
    body: JSON.stringify({
      customer_name: input.customerName,
      phone: input.phone ?? "",
      delivery_address: input.address,
      landmark: input.landmark ?? "",
      items: input.items.map((item) => ({
        menu_id: item.id,
        quantity: item.quantity,
        price: item.price,
        customization: item.configuration
          ? {
              variant: item.configuration.variant,
              add_ons: item.configuration.addOns,
              customizations: item.configuration.customizations,
            }
          : undefined,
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
