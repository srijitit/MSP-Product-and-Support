import { createContext, ReactNode, useCallback, useContext, useEffect, useState } from "react";
import { fetchLatestOrder, type CreatedOrder } from "../services/orders";

type OrderContextType = {
  latestOrder: CreatedOrder | null;
  createOrder: (order: CreatedOrder) => void;
  refreshLatestOrder: () => Promise<void>;
};

const OrderContext = createContext<OrderContextType | null>(null);
let cachedLatestOrder: CreatedOrder | null = null;

export function OrderProvider({ children }: { children: ReactNode }) {
  const [latestOrder, setLatestOrder] = useState<CreatedOrder | null>(cachedLatestOrder);

  const createOrder = useCallback((order: CreatedOrder) => {
    cachedLatestOrder = order;
    setLatestOrder(order);
  }, []);

  const refreshLatestOrder = useCallback(async () => {
    try {
      const nextOrder = await fetchLatestOrder();
      if (!nextOrder) {
        return;
      }

      cachedLatestOrder = nextOrder;
      setLatestOrder(nextOrder);
    } catch {
      // Keep the last known order if the refresh fails.
    }
  }, []);

  useEffect(() => {
    void refreshLatestOrder();
  }, [refreshLatestOrder]);

  return (
    <OrderContext.Provider value={{ latestOrder, createOrder, refreshLatestOrder }}>
      {children}
    </OrderContext.Provider>
  );
}

export function useOrders() {
  const orders = useContext(OrderContext);

  if (!orders) {
    throw new Error("useOrders must be used inside OrderProvider");
  }

  return orders;
}

export const deliveryStatusLabels: Record<CreatedOrder["status"], string> = {
  pending: "Order pending",
  pending_payment_verification: "UPI - Awaiting Verification",
  preparing: "Preparing your order",
  out_for_delivery: "Out for delivery",
  delivered: "Delivered",
  cancelled: "Order cancelled",
  canceled: "Order cancelled",
};
