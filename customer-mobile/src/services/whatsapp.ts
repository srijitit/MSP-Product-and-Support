import type { CreatedOrder } from "./orders";

const whatsappE164Pattern = /^\+[1-9]\d{7,14}$/;

export const DEFAULT_WHATSAPP_SUPPORT_GREETING =
  "Hello! I need help with my order.";
export const DEFAULT_WHATSAPP_ORDER_GREETING =
  "Hello! Please find my order details below.";

export const sanitizeWhatsAppNumber = (
  value: string | null | undefined
): string | null => {
  const number = value?.trim() ?? "";
  return whatsappE164Pattern.test(number) ? number : null;
};

export const buildWhatsAppUrl = (
  number: string | null | undefined,
  message: string
): string | null => {
  const phone = sanitizeWhatsAppNumber(number);
  if (!phone) return null;

  return `https://wa.me/${phone.slice(1)}?text=${encodeURIComponent(message)}`;
};

export const buildWhatsAppShareUrl = (message: string): string =>
  `https://wa.me/?text=${encodeURIComponent(message)}`;

const renderGreeting = (
  template: string | null | undefined,
  fallback: string,
  variables: Record<string, string>
): string =>
  (template?.trim() || fallback).replace(
    /\{([a-z_]+)\}/gi,
    (placeholder, key: string) => variables[key.toLowerCase()] ?? placeholder
  );

export const buildWhatsAppSupportMessage = (
  template: string | null | undefined,
  brandName: string
): string =>
  renderGreeting(template, DEFAULT_WHATSAPP_SUPPORT_GREETING, {
    brand: brandName,
  });

export const buildOrderWhatsAppMessage = (
  order: CreatedOrder,
  brandName: string,
  greetingTemplate?: string | null
): string => {
  const items = order.items?.length
    ? order.items
        .map((item) => {
          const itemTotal =
            item.total ?? item.price * item.quantity;
          const customization = item.customizationSummary
            ? ` (${item.customizationSummary})`
            : "";
          return `• ${item.quantity} × ${item.name}${customization} — ₹${itemTotal}`;
        })
        .join("\n")
    : "Item details unavailable";
  const greeting = renderGreeting(
    greetingTemplate,
    DEFAULT_WHATSAPP_ORDER_GREETING,
    {
      brand: brandName,
      order_id: String(order.id),
    }
  );
  const paymentMode =
    order.paymentMode === "cash_on_delivery"
      ? "Cash on delivery"
      : order.paymentMode || "Not specified";

  return [
    greeting,
    "",
    `Order ID: ${order.id}`,
    "Items:",
    items,
    ...(order.deliveryFee && order.deliveryFee > 0
      ? [`Delivery fee: ₹${order.deliveryFee}`]
      : []),
    `Total: ₹${order.total}`,
    `Payment mode: ${paymentMode}`,
  ].join("\n");
};
