import type { FoodItem } from "../context/CartContext";
import { API_BASE_URL } from "./api";

const CART_SESSION_ENDPOINTS = ["/cart-session", "/cart/session"];

const parseResponse = async (response: Response): Promise<unknown> => {
  if (response.status === 204) return null;

  const contentType = response.headers.get("content-type") ?? "";
  if (!contentType.includes("application/json")) {
    throw new Error("The cart session endpoint did not return JSON.");
  }

  return response.json();
};

export const fetchCartSession = async (
  sessionId: string
): Promise<unknown | null> => {
  let lastError: unknown;
  let sawNetworkOrServerError = false;

  for (const endpoint of CART_SESSION_ENDPOINTS) {
    try {
      const response = await fetch(
        `${API_BASE_URL.replace(/\/$/, "")}${endpoint}?session_id=${encodeURIComponent(sessionId)}`,
        {
          method: "GET",
          headers: {
            Accept: "application/json",
          },
          credentials: "include",
        }
      );

      if (response.status === 404) {
        continue;
      }

      if (!response.ok) {
        sawNetworkOrServerError = true;
        throw new Error(`Cart session request failed: ${response.status}`);
      }

      return await parseResponse(response);
    } catch (error) {
      sawNetworkOrServerError = true;
      lastError = error;
    }
  }

  if (!sawNetworkOrServerError) return null;
  throw lastError ?? new Error("Unable to load the cart session.");
};

export const saveCartSession = async (
  sessionId: string,
  items: FoodItem[]
): Promise<void> => {
  let lastError: unknown;

  for (const endpoint of CART_SESSION_ENDPOINTS) {
    try {
      const response = await fetch(
        `${API_BASE_URL.replace(/\/$/, "")}${endpoint}`,
        {
          method: "POST",
          headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
          },
          credentials: "include",
          body: JSON.stringify({
            session_id: sessionId,
            items: items.map((item) => ({
              menu_id: item.id,
              name: item.name,
              price: item.price,
              image: item.image,
              quantity: item.quantity,
              configuration_key: item.configurationKey,
              configuration: item.configuration,
              special_instructions: item.notes ?? "",
            })),
          }),
        }
      );

      if (response.status === 404) {
        continue;
      }

      if (!response.ok) {
        throw new Error(`Cart session save failed: ${response.status}`);
      }

      await parseResponse(response);
      return;
    } catch (error) {
      lastError = error;
    }
  }

  throw lastError ?? new Error("Unable to save the cart session.");
};
