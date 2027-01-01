import { router } from "expo-router";
import { useEffect, useRef } from "react";
import {
  Animated,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from "react-native";
import { useOrders } from "../context/OrderContext";
import { fetchLatestOrder, fetchOrderById } from "../services/orders";
import { Radius, Shadows, ThemeTokens } from "../constants/theme";
import SupportPhoneLink from "../components/SupportPhoneLink";
import SupportEmailLink from "../components/SupportEmailLink";
import WhatsAppActionButton from "../components/WhatsAppActionButton";
import { useBrand } from "../context/BrandContext";
import { buildOrderWhatsAppMessage } from "../services/whatsapp";

type Stage = {
  key: string;
  label: string;
  description: string;
  detail: string;
};

const stages: Stage[] = [
  {
    key: "pending",
    label: "Order pending",
    description: "Waiting for confirmation",
    detail: "Your order is waiting for confirmation from the kitchen.",
  },
  {
    key: "preparing",
    label: "Preparing",
    description: "Kitchen is cooking",
    detail: "The kitchen is preparing your food fresh and hot.",
  },
  {
    key: "out_for_delivery",
    label: "Out for delivery",
    description: "Courier is on the way",
    detail: "Your driver is heading to your location now.",
  },
  {
    key: "delivered",
    label: "Delivered",
    description: "Enjoy your meal",
    detail: "Your order has arrived and is ready to enjoy.",
  },
];

const getCurrentStageIndex = (status?: string) => {
  if (status === "delivered") return 3;
  if (status === "out_for_delivery") return 2;
  if (status === "preparing") return 1;
  if (status === "pending") return 0;
  return 0;
};

const formatDurationText = (value?: string) => {
  if (!value) {
    return "";
  }

  const raw = String(value).trim();

  if (!raw) {
    return "";
  }

  if (/^\d{1,2}:\d{2}(:\d{2})?$/.test(raw) || /^\d{4}-\d{2}-\d{2}/.test(raw)) {
    return "";
  }

  const hourMatch = raw.match(/(\d+(?:\.\d+)?)\s*(?:hr|hrs|hour|hours|h)/i);
  if (hourMatch) {
    const hours = Number(hourMatch[1]);
    return `${hours} ${hours === 1 ? "hr" : "hrs"}`;
  }

  const minuteMatch = raw.match(/(\d+(?:\.\d+)?)\s*(?:min|mins|minute|minutes|m)/i);
  if (minuteMatch) {
    const minutes = Number(minuteMatch[1]);
    return `${minutes} ${minutes === 1 ? "min" : "mins"}`;
  }

  const plainNumberMatch = raw.match(/(\d+(?:\.\d+)?)/);
  if (plainNumberMatch) {
    const valueNumber = Number(plainNumberMatch[1]);
    if (valueNumber >= 60) {
      const hours = valueNumber / 60;
      return `${hours} ${hours === 1 ? "hr" : "hrs"}`;
    }

    return `${valueNumber} ${valueNumber === 1 ? "min" : "mins"}`;
  }

  return "";
};

function OrderProgress({ currentStageIndex, progress }: { currentStageIndex: number; progress: `${number}%` }) {
  return (
    <View style={styles.progressCard}>
      <View style={styles.progressTrack}>
        <View style={[styles.progressFill, { width: progress }]} />
      </View>

      <View style={styles.stageRow}>
        {stages.map((stage, index) => {
          const isComplete = index <= currentStageIndex;
          const isCurrent = index === currentStageIndex;

          return (
            <View key={stage.key} style={styles.stageItem}>
              <View
                style={[
                  styles.stageDot,
                  isComplete && styles.stageDotComplete,
                  isCurrent && styles.stageDotCurrent,
                ]}
              >
                <Text style={[styles.stageNumber, isComplete && styles.stageNumberComplete]}>
                  {isComplete ? "✓" : index + 1}
                </Text>
              </View>
              <Text style={[styles.stageLabel, isCurrent && styles.stageLabelCurrent]} numberOfLines={2}>
                {stage.label}
              </Text>
            </View>
          );
        })}
      </View>
    </View>
  );
}

export default function OrderStatusScreen() {
  const { brand } = useBrand();
  const { latestOrder, createOrder, refreshLatestOrder } = useOrders();
  const blinkOpacity = useRef(new Animated.Value(1)).current;
  const pulseScale = useRef(new Animated.Value(1)).current;
  const pulseOpacity = useRef(new Animated.Value(0.45)).current;

  useEffect(() => {
    const animation = Animated.loop(
      Animated.sequence([
        Animated.timing(blinkOpacity, {
          toValue: 0.35,
          duration: 700,
          useNativeDriver: true,
        }),
        Animated.timing(blinkOpacity, {
          toValue: 1,
          duration: 700,
          useNativeDriver: true,
        }),
      ])
    );

    animation.start();
    const pulseAnimation = Animated.loop(
      Animated.sequence([
        Animated.parallel([
          Animated.timing(pulseScale, {
            toValue: 1.8,
            duration: 900,
            useNativeDriver: true,
          }),
          Animated.timing(pulseOpacity, {
            toValue: 0,
            duration: 900,
            useNativeDriver: true,
          }),
        ]),
        Animated.parallel([
          Animated.timing(pulseScale, {
            toValue: 1,
            duration: 0,
            useNativeDriver: true,
          }),
          Animated.timing(pulseOpacity, {
            toValue: 0.45,
            duration: 0,
            useNativeDriver: true,
          }),
        ]),
      ])
    );

    pulseAnimation.start();
    return () => {
      animation.stop();
      pulseAnimation.stop();
    };
  }, [blinkOpacity, pulseOpacity, pulseScale]);

  const handleBack = () => {
    if (router.canGoBack()) {
      router.back();
      return;
    }

    router.replace("/(tabs)");
  };

  useEffect(() => {
    let isActive = true;

    const refreshStatus = async () => {
      try {
        const nextOrder = latestOrder?.id ? await fetchOrderById(latestOrder.id) : await fetchLatestOrder();

        if (!isActive || !nextOrder) {
          return;
        }

        if (
          nextOrder.status !== latestOrder?.status ||
          nextOrder.total !== latestOrder?.total ||
          nextOrder.paymentMode !== latestOrder?.paymentMode ||
          nextOrder.paymentStatus !== latestOrder?.paymentStatus ||
          nextOrder.paymentClaimedAt !== latestOrder?.paymentClaimedAt ||
          JSON.stringify(nextOrder.items) !== JSON.stringify(latestOrder?.items) ||
          nextOrder.estimatedTime !== latestOrder?.estimatedTime ||
          nextOrder.createdAt !== latestOrder?.createdAt
        ) {
          createOrder(nextOrder);
        }
      } catch {
        // Ignore refresh errors so the UI can keep rendering the latest known order.
      }
    };

    void refreshStatus();
    const refreshTimer = setInterval(() => {
      void refreshStatus();
    }, 10000);

    return () => {
      isActive = false;
      clearInterval(refreshTimer);
    };
  }, [latestOrder, createOrder]);

  useEffect(() => {
    void refreshLatestOrder();
  }, [refreshLatestOrder]);

  const currentStageIndex = getCurrentStageIndex(latestOrder?.status);
  const isCancelled = latestOrder?.status === "cancelled" || latestOrder?.status === "canceled";
  const isPaymentVerificationPending =
    latestOrder?.status === "pending_payment_verification";
  const progress = isCancelled ? "0%" : `${(currentStageIndex / (stages.length - 1)) * 100}%` as `${number}%`;
  const activeStage = isCancelled
    ? {
        key: "cancelled",
        label: "Order cancelled",
        description: "Order cancelled",
        detail: "This order has been cancelled by the restaurant or admin.",
      }
    : latestOrder?.status === "pending_payment_verification"
      ? {
          key: "pending_payment_verification",
          label: "Payment verification pending",
          description: "Payment verification pending",
          detail: "Your UPI payment is awaiting verification by the restaurant. The kitchen will confirm the order after payment is checked.",
        }
      : stages[currentStageIndex];
  const shouldShowEta =
    !!latestOrder?.estimatedTime &&
    (latestOrder.status === "preparing" || latestOrder.status === "out_for_delivery");

  const etaLabel = shouldShowEta
    ? latestOrder?.estimatedTime
      ? `ETA ${formatDurationText(latestOrder.estimatedTime) || "18 mins"}`
      : "ETA 18 mins"
    : "";

  const timelineStages = isPaymentVerificationPending
    ? [
        {
          key: "payment_verification",
          label: "UPI payment verification",
          detail: "The restaurant is checking the payment before confirming the order.",
        },
        ...stages.slice(1),
      ]
    : isCancelled
    ? [
        {
          key: "cancelled",
          label: "Order cancelled",
          detail: "This order has been cancelled by the restaurant or admin.",
        },
      ]
    : stages;

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.scrollContent}>
        <View style={styles.header}>
          <TouchableOpacity accessibilityLabel="Go back" style={styles.backButton} onPress={handleBack}>
            <Text style={styles.backButtonText}>‹</Text>
          </TouchableOpacity>
          <Text style={styles.headerTitle}>Order status</Text>
          <View style={styles.headerSpacer} />
        </View>

        {!latestOrder ? (
          <>
            <View style={styles.emptyState}>
              <Text style={styles.emptyIcon}>📦</Text>
              <Text style={styles.emptyTitle}>No active order</Text>
              <Text style={styles.emptyText}>
                Place an order and track every step of its delivery here.
              </Text>
              <TouchableOpacity style={styles.primaryButton} onPress={() => router.replace("/(tabs)")}>
                <Text style={styles.primaryButtonText}>Browse menu</Text>
              </TouchableOpacity>
            </View>
            <OrderProgress currentStageIndex={currentStageIndex} progress={progress} />
          </>
        ) : (
          <>
            <View style={styles.summaryCard}>
              <View style={styles.summaryHeader}>
                <View style={styles.summaryTextWrap}>
                  <Text style={styles.summaryTitle}>
                    {isCancelled ? "Order cancelled" : activeStage.description}
                  </Text>
                </View>
                <View style={styles.priceBadge}>
                  <Text style={styles.summaryTotal}>₹{latestOrder.total}</Text>
                </View>
              </View>

              <Text style={styles.summaryDescription}>{isCancelled ? activeStage.detail : activeStage.detail}</Text>

              <View style={styles.summaryMeta}>
                {shouldShowEta ? (
                  <Animated.View
                    style={[styles.metaPill, { opacity: blinkOpacity }]}
                  >
                    <Text style={styles.metaPillText}>{etaLabel}</Text>
                  </Animated.View>
                ) : null}
              </View>
            </View>

            {brand.supportPhone || brand.supportEmail ? (
              <View style={styles.supportCard}>
                <Text style={styles.supportTitle}>
                  Need help with your order?
                </Text>
                {brand.supportPhone ? <SupportPhoneLink label="Call Kitchen" /> : null}
                <SupportEmailLink label="Email support" />
              </View>
            ) : null}
            <WhatsAppActionButton
              label="Send Order Details on WhatsApp"
              message={buildOrderWhatsAppMessage(
                latestOrder,
                brand.name,
                brand.whatsappOrderGreeting
              )}
              style={styles.orderWhatsAppButton}
            />

            {!isPaymentVerificationPending ? (
              <OrderProgress currentStageIndex={currentStageIndex} progress={progress} />
            ) : null}

            <View style={styles.timelineCard}>
              <Text style={styles.timelineTitle}>
                {isCancelled
                  ? "Order update"
                  : isPaymentVerificationPending
                    ? "Payment verification"
                    : "Delivery timeline"}
              </Text>
              {timelineStages.map((stage, index) => {
                const isComplete = isCancelled ? false : index <= currentStageIndex;
                const isCurrent = isCancelled ? true : index === currentStageIndex;

                return (
                  <View key={stage.key} style={styles.timelineRow}>
                    <View style={styles.timelineRail}>
                      <View style={styles.timelineDotWrapper}>
                        {isCurrent && (
                          <Animated.View
                            style={[
                              styles.timelinePulse,
                              {
                                opacity: pulseOpacity,
                                transform: [{ scale: pulseScale }],
                              },
                            ]}
                          />
                        )}
                        <View
                          style={[
                            styles.timelineDot,
                            isComplete && styles.timelineDotComplete,
                            isCurrent && styles.timelineDotCurrent,
                          ]}
                        />
                      </View>
                      {index < timelineStages.length - 1 && !isCancelled && (
                        <View
                          style={[
                            styles.timelineLine,
                            index < currentStageIndex && styles.timelineLineComplete,
                          ]}
                        />
                      )}
                    </View>
                    <View style={styles.timelineContent}>
                      <Text style={[styles.timelineStage, isCurrent && styles.timelineStageCurrent]}>
                        {stage.label}
                      </Text>
                      <Text style={styles.timelineDescription}>{stage.detail}</Text>
                    </View>
                  </View>
                );
              })}
            </View>
            {isPaymentVerificationPending ? (
              <TouchableOpacity
                accessibilityRole="button"
                style={styles.primaryButton}
                onPress={() =>
                  router.push({
                    pathname: "/order-success",
                    params: { total: String(latestOrder.total) },
                  })
                }
              >
                <Text style={styles.primaryButtonText}>Continue UPI payment</Text>
              </TouchableOpacity>
            ) : null}
          </>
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
  scrollContent: {
    paddingBottom: 32,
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
  summaryCard: {
    margin: 20,
    marginBottom: 14,
    padding: 20,
    borderRadius: Radius.xl,
    backgroundColor: ThemeTokens.primary,
    shadowColor: ThemeTokens.primary,
    shadowOffset: { width: 0, height: 12 },
    shadowOpacity: 0.2,
    shadowRadius: 18,
    elevation: 6,
  },
  supportCard: {
    marginHorizontal: 20,
    marginBottom: 14,
    padding: 16,
    borderRadius: Radius.lg,
    backgroundColor: ThemeTokens.surface,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    gap: 8,
  },
  supportTitle: {
    color: ThemeTokens.text,
    fontSize: 14,
    fontWeight: "800",
  },
  orderWhatsAppButton: {
    marginHorizontal: 20,
    marginBottom: 14,
  },
  summaryHeader: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "flex-start",
  },
  summaryTextWrap: {
    flex: 1,
    paddingRight: 12,
  },
  summaryTitle: {
    color: ThemeTokens.onPrimary,
    fontSize: 24,
    fontWeight: "800",
    marginTop: 8,
    maxWidth: 210,
  },
  summaryDescription: {
    color: ThemeTokens.primarySoft,
    fontSize: 14,
    lineHeight: 20,
    marginTop: 12,
  },
  priceBadge: {
    backgroundColor: "rgba(255,255,255,0.12)",
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 12,
  },
  summaryTotal: {
    color: "#FFFFFF",
    fontSize: 18,
    fontWeight: "800",
  },
  summaryMeta: {
    flexDirection: "row",
    alignItems: "center",
    marginTop: 18,
    gap: 10,
  },
  metaPill: {
    backgroundColor: "rgba(255,255,255,0.15)",
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 7,
  },
  metaPillText: {
    color: ThemeTokens.onPrimary,
    fontSize: 12,
    fontWeight: "700",
  },
  metaPillSecondary: {
    backgroundColor: ThemeTokens.primarySoft,
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 7,
  },
  metaPillSecondaryText: {
    color: ThemeTokens.primary,
    fontSize: 12,
    fontWeight: "800",
  },
  progressCard: {
    marginHorizontal: 20,
    padding: 20,
    borderRadius: Radius.lg,
    backgroundColor: ThemeTokens.surface,
    ...Shadows.sm,
  },
  progressTrack: {
    height: 7,
    marginHorizontal: 6,
    backgroundColor: ThemeTokens.border,
    borderRadius: 5,
    overflow: "hidden",
  },
  progressFill: {
    height: "100%",
    backgroundColor: ThemeTokens.primary,
    borderRadius: 5,
  },
  stageRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    marginTop: -18,
  },
  stageItem: {
    width: "25%",
    alignItems: "center",
  },
  stageDot: {
    width: 30,
    height: 30,
    borderRadius: 15,
    borderWidth: 2,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
    alignItems: "center",
    justifyContent: "center",
  },
  stageDotComplete: {
    borderColor: ThemeTokens.primary,
    backgroundColor: ThemeTokens.primary,
  },
  stageDotCurrent: {
    borderColor: ThemeTokens.primary,
    shadowColor: ThemeTokens.primary,
    shadowOffset: { width: 0, height: 0 },
    shadowOpacity: 0.3,
    shadowRadius: 6,
    elevation: 3,
  },
  stageNumber: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
    fontWeight: "800",
  },
  stageNumberComplete: {
    color: ThemeTokens.onPrimary,
  },
  stageLabel: {
    color: ThemeTokens.textMuted,
    fontSize: 10,
    fontWeight: "700",
    textAlign: "center",
    marginTop: 8,
    lineHeight: 14,
  },
  stageLabelCurrent: {
    color: ThemeTokens.text,
  },
  timelineCard: {
    margin: 20,
    marginTop: 14,
    padding: 20,
    borderRadius: Radius.lg,
    backgroundColor: ThemeTokens.surface,
    ...Shadows.sm,
  },
  timelineTitle: {
    color: ThemeTokens.text,
    fontSize: 17,
    fontWeight: "800",
    marginBottom: 18,
  },
  timelineRow: {
    flexDirection: "row",
    minHeight: 72,
  },
  timelineRail: {
    width: 26,
    alignItems: "center",
  },
  timelineDot: {
    width: 12,
    height: 12,
    borderRadius: 6,
    borderWidth: 2,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
    zIndex: 1,
  },
  timelineDotWrapper: {
    width: 16,
    height: 16,
    alignItems: "center",
    justifyContent: "center",
  },
  timelinePulse: {
    position: "absolute",
    top: -8,
    left: -8,
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: ThemeTokens.primary,
    zIndex: 0,
  },
  timelineDotComplete: {
    borderColor: ThemeTokens.primary,
    backgroundColor: ThemeTokens.primary,
  },
  timelineDotCurrent: {
    width: 16,
    height: 16,
    borderRadius: 8,
    borderColor: ThemeTokens.primary,
    backgroundColor: ThemeTokens.primary,
  },
  timelineLine: {
    position: "absolute",
    top: 12,
    bottom: -6,
    width: 2,
    backgroundColor: ThemeTokens.border,
  },
  timelineLineComplete: {
    backgroundColor: ThemeTokens.primary,
  },
  timelineContent: {
    flex: 1,
    paddingLeft: 12,
    paddingBottom: 14,
  },
  timelineStage: {
    color: ThemeTokens.textMuted,
    fontSize: 14,
    fontWeight: "700",
  },
  timelineStageCurrent: {
    color: ThemeTokens.text,
  },
  timelineDescription: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    marginTop: 4,
    lineHeight: 17,
  },
  emptyState: {
    margin: 20,
    padding: 28,
    borderRadius: Radius.xl,
    backgroundColor: ThemeTokens.surface,
    alignItems: "center",
    ...Shadows.sm,
  },
  emptyIcon: {
    fontSize: 48,
  },
  emptyTitle: {
    color: ThemeTokens.text,
    fontSize: 20,
    fontWeight: "800",
    marginTop: 14,
  },
  emptyText: {
    color: ThemeTokens.textMuted,
    fontSize: 14,
    lineHeight: 21,
    textAlign: "center",
    marginTop: 8,
  },
  primaryButton: {
    backgroundColor: ThemeTokens.primary,
    borderRadius: 14,
    paddingHorizontal: 22,
    paddingVertical: 13,
    marginTop: 22,
  },
  primaryButtonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 14,
    fontWeight: "800",
  },
});
