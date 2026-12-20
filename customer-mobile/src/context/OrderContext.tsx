import { createContext, ReactNode, useContext, useEffect, useState } from "react";
import { fetchLatestOrder } from "../services/orders";

type DeliveryStatus = "pending" | "preparing" | "out_for_delivery" | "delivered" | "cancelled" | "canceled";

type LatestOrder = {
  id: number;
  total: number;
  status: DeliveryStatus;
  estimatedTime?: string;
  createdAt?: string;
};

type OrderContextType = {
  latestOrder: LatestOrder | null;
  createOrder: (order: LatestOrder) => void;
  refreshLatestOrder: () => Promise<void>;
};

const OrderContext = createContext<OrderContextType | null>(null);
let cachedLatestOrder: LatestOrder | null = null;

export function OrderProvider({ children }: { children: ReactNode }) {
  const [latestOrder, setLatestOrder] = useState<LatestOrder | null>(cachedLatestOrder);

  const createOrder = (order: LatestOrder) => {
    cachedLatestOrder = order;
    setLatestOrder(order);
  };

  const refreshLatestOrder = async () => {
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
  };

  useEffect(() => {
    void refreshLatestOrder();
  }, []);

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

export const deliveryStatusLabels: Record<DeliveryStatus, string> = {
  pending: "Order pending",
  preparing: "Preparing your order",
  out_for_delivery: "Out for delivery",
  delivered: "Delivered",
  cancelled: "Order cancelled",
  canceled: "Order cancelled",
};
