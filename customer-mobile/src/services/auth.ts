import { Platform } from "react-native";

export type CustomerProfile = {
  id: number;
  name: string;
  email: string;
  phone?: string;
  address?: string;
};

export type AuthPayload = {
  name?: string;
  email: string;
  phone?: string;
  address: string;
  password: string;
  password_confirmation?: string;
};

const API_BASE_URL =
  process.env.EXPO_PUBLIC_API_URL ??
  (Platform.OS === "android"
    ? "http://10.0.2.2:8000/api"
    : "http://localhost:8000/api");

const buildRegistrationPayloads = (payload: AuthPayload): Record<string, unknown>[] => {
  const safeName = payload.name?.trim() ?? "";
  const safeEmail = payload.email?.trim() ?? "";
  const safePhone = payload.phone?.trim() ?? "";
  const safeAddress = payload.address?.trim() ?? "";

  const base = {
    name: safeName,
    email: safeEmail,
    phone: safePhone,
    address: safeAddress,
    password: payload.password,
    password_confirmation: payload.password_confirmation ?? payload.password,
  };

  return [base];
};

const normalizeCustomer = (payload: unknown): CustomerProfile | null => {
  if (!payload || typeof payload !== "object") return null;

  const value = payload as Record<string, unknown>;
  const customer =
    (value.customer as Record<string, unknown> | undefined) ??
    (value.user as Record<string, unknown> | undefined) ??
    (value.data as Record<string, unknown> | undefined) ??
    value;

  if (!customer || typeof customer !== "object") return null;

  const id = Number(
    (customer.id as number | string | undefined) ??
      (value.id as number | string | undefined) ??
      0
  );

  const name = String(
    (customer.name as string | undefined) ??
      (value.name as string | undefined) ??
      "Customer"
  );

  const email = String(
    (customer.email as string | undefined) ??
      (value.email as string | undefined) ??
      ""
  );

  if (!email) return null;

  return {
    id: Number.isFinite(id) ? id : 0,
    name: name || "Customer",
    email,
    phone: String((customer.phone as string | undefined) ?? (value.phone as string | undefined) ?? ""),
    address: String((customer.address as string | undefined) ?? (value.address as string | undefined) ?? ""),
  };
};

async function requestJson<T>(
  endpoint: string,
  body: Record<string, unknown>
): Promise<T> {
  const url = `${API_BASE_URL.replace(/\/$/, "")}/${endpoint.replace(/^\//, "")}`;

  const response = await fetch(url, {
    method: "POST",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
    },
    body: JSON.stringify(body),
  });

  const contentType = response.headers.get("content-type") ?? "";
  const responseText = await response.text();
  let data: T;

  try {
    data = JSON.parse(responseText) as T;
  } catch {
    if (response.ok && !contentType.includes("application/json")) {
      throw new Error(
        `Signup endpoint returned HTML instead of JSON. Check that ${url} is a registered API route.`
      );
    }

    data = {} as T;
  }

  if (!response.ok) {
    const validationErrors = (data as Record<string, unknown>)?.errors;
    const validationMessage =
      validationErrors && typeof validationErrors === "object"
        ? Object.values(validationErrors as Record<string, unknown>)
            .flatMap((value) => (Array.isArray(value) ? value : [value]))
            .filter((value): value is string => typeof value === "string")
            .join(" ")
        : "";
    const message =
      validationMessage ||
      ((data as Record<string, unknown>)?.message ??
        (data as Record<string, unknown>)?.error ??
        "Authentication failed");
    throw new Error(String(message));
  }

  return data;
}

async function tryEndpoints<T>(
  endpoints: string[],
  payload: Record<string, unknown> | Record<string, unknown>[]
): Promise<T> {
  let lastError: Error | null = null;

  for (const endpoint of endpoints) {
    const requestBodies = Array.isArray(payload) ? payload : [payload];

    for (const requestBody of requestBodies) {
      try {
        return await requestJson<T>(endpoint, requestBody);
      } catch (error) {
        lastError = error instanceof Error ? error : new Error("Authentication failed");
      }
    }
  }

  throw lastError ?? new Error("Authentication failed");
}

export async function loginCustomer(payload: { email: string; password: string }) {
  const response = await tryEndpoints<Record<string, unknown>>(
    [
      "/customer/login",
    ],
    payload
  );

  const customer = normalizeCustomer(response);
  const message =
    (response.message as string | undefined) ??
    (response.success as string | undefined) ??
    "Login successful";

  return {
    customer,
    message: typeof message === "string" ? message : "Login successful",
  };
}

export async function registerCustomer(payload: AuthPayload) {
  const response = await tryEndpoints<Record<string, unknown>>(
    [
      "/customer/register",
    ],
    buildRegistrationPayloads(payload)
  );

  const customer = normalizeCustomer(response);
  const message =
    (response.message as string | undefined) ??
    (response.success as string | undefined) ??
    "Registration successful";

  return {
    customer,
    message: typeof message === "string" ? message : "Registration successful",
  };
}
