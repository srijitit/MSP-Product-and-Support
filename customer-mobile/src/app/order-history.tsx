import { router } from "expo-router";
import { useEffect, useState } from "react";
import { SafeAreaView, ScrollView, StyleSheet, Text, TouchableOpacity, View } from "react-native";
import { fetchOrderHistory, type CreatedOrder } from "../services/orders";
import { Radius, Shadows, ThemeTokens } from "../constants/theme";

const formatStatusLabel = (status?: string) => {
  if (!status) return "Pending";

  const labels: Record<string, string> = {
    pending: "Pending",
    preparing: "Preparing",
    out_for_delivery: "Out for delivery",
    delivered: "Delivered",
    cancelled: "Cancelled",
    canceled: "Cancelled",
  };

  return labels[status] ?? status.replace(/_/g, " ");
};

const formatHistoryDate = (value?: string) => {
  if (!value) return "-";

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return value;
  }

  return date.toLocaleDateString(undefined, {
    day: "numeric",
    month: "short",
    year: "numeric",
  });
};

export default function OrderHistoryScreen() {
  const [orders, setOrders] = useState<CreatedOrder[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const loadOrders = async () => {
      try {
        const nextOrders = await fetchOrderHistory(20);
        setOrders(nextOrders);
      } catch {
        setOrders([]);
      } finally {
        setLoading(false);
      }
    };

    void loadOrders();
  }, []);

  return (
    <SafeAreaView style={styles.container}>
      <View style={styles.header}>
        <TouchableOpacity accessibilityLabel="Go back" style={styles.backButton} onPress={() => router.back()}>
          <Text style={styles.backButtonText}>‹</Text>
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Order history</Text>
        <View style={styles.headerSpacer} />
      </View>

      <ScrollView contentContainerStyle={styles.content}>
        {loading ? (
          <Text style={styles.emptyText}>Loading order history...</Text>
        ) : orders.length === 0 ? (
          <Text style={styles.emptyText}>No order history found.</Text>
        ) : (
          orders.map((order) => (
            <View key={order.id} style={styles.orderCard}>
              <View style={styles.rowTop}>
                <Text style={styles.orderLabel}>Order #{order.id}</Text>
                <Text style={styles.orderDate}>{formatHistoryDate(order.createdAt)}</Text>
              </View>

              <View style={styles.rowMiddle}>
                <Text style={styles.status}>{formatStatusLabel(order.status)}</Text>
                <Text style={styles.total}>₹{order.total}</Text>
              </View>
            </View>
          ))
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: ThemeTokens.background,
  },
  header: {
    height: 64,
    paddingHorizontal: 20,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    backgroundColor: ThemeTokens.surface,
    borderBottomWidth: 1,
    borderBottomColor: ThemeTokens.border,
  },
  backButton: {
    width: 40,
    height: 40,
    borderRadius: Radius.pill,
    backgroundColor: ThemeTokens.primarySoft,
    alignItems: "center",
    justifyContent: "center",
  },
  backButtonText: {
    color: ThemeTokens.primary,
    fontSize: 32,
    lineHeight: 32,
    marginTop: -2,
  },
  headerTitle: {
    color: ThemeTokens.text,
    fontSize: 18,
    fontWeight: "800",
  },
  headerSpacer: {
    width: 40,
  },
  content: {
    padding: 20,
  },
  orderCard: {
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.md,
    padding: 16,
    marginBottom: 16,
    ...Shadows.sm,
  },
  rowTop: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },
  orderLabel: {
    color: ThemeTokens.text,
    fontSize: 15,
    fontWeight: "800",
  },
  orderDate: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    fontWeight: "700",
  },
  rowMiddle: {
    marginTop: 12,
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },
  status: {
    color: ThemeTokens.primary,
    fontSize: 14,
    fontWeight: "700",
  },
  total: {
    color: ThemeTokens.text,
    fontSize: 18,
    fontWeight: "800",
  },
  emptyText: {
    color: ThemeTokens.textMuted,
    fontSize: 14,
    textAlign: "center",
    marginTop: 20,
  },
});
