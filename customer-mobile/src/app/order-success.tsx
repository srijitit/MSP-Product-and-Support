import { useEffect, useState } from "react";
import { router, useLocalSearchParams } from "expo-router";
import { Image } from "expo-image";
import * as Print from "expo-print";
import QRCode from "react-native-qrcode-svg";
import {
    Linking,
    Platform,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
    TouchableOpacity,
    View,
} from "react-native";
import { deliveryStatusLabels, useOrders } from "../context/OrderContext";
import { Radius, Shadows, ThemeTokens } from "../constants/theme";
import { brandConfig } from "../constants/brand";
import { BrandBanner } from "../components/BrandBanner";
import { useBrand } from "../context/BrandContext";
import WhatsAppActionButton from "../components/WhatsAppActionButton";
import { buildOrderWhatsAppMessage } from "../services/whatsapp";
import {
  buildOrderReceiptHtml,
  calculateInclusiveGstBreakdown,
  type InvoicePaperSize,
} from "../services/invoice";
import { fetchOrderById, submitUpiPaymentClaim } from "../services/orders";

export default function OrderSuccessScreen() {
  const { brand } = useBrand();
  const params = useLocalSearchParams<{ total?: string }>();
  const total = Number(params.total ?? 0);
  const { latestOrder, createOrder } = useOrders();
  const [printError, setPrintError] = useState("");
  const [utr, setUtr] = useState("");
  const [claimingPayment, setClaimingPayment] = useState(false);
  const [claimError, setClaimError] = useState("");
  const [paymentLinkError, setPaymentLinkError] = useState("");
  const isPendingUpiPayment =
    latestOrder?.paymentMode === "upi" &&
    latestOrder.paymentStatus !== "verified";
  const amountDue = latestOrder?.total ?? total;

  useEffect(() => {
    if (
      !latestOrder ||
      latestOrder.paymentMode !== "upi" ||
      latestOrder.paymentStatus === "verified"
    ) {
      return;
    }

    let active = true;
    const refreshPaymentStatus = async () => {
      const currentOrder = latestOrder;
      const refreshed = await fetchOrderById(currentOrder.id);
      if (!active || !refreshed) return;

      if (
        refreshed.status !== currentOrder.status ||
        refreshed.paymentStatus !== currentOrder.paymentStatus ||
        refreshed.utr !== currentOrder.utr ||
        refreshed.paymentClaimedAt !== currentOrder.paymentClaimedAt
      ) {
        createOrder({
          ...currentOrder,
          ...refreshed,
          upiPaymentUri: currentOrder.upiPaymentUri,
          upiPayeeName: currentOrder.upiPayeeName,
          upiId: currentOrder.upiId,
          paymentConfirmationToken: currentOrder.paymentConfirmationToken,
          utr: refreshed.utr ?? currentOrder.utr,
        });
      }
    };

    void refreshPaymentStatus();
    const timer = setInterval(() => void refreshPaymentStatus(), 8000);
    return () => {
      active = false;
      clearInterval(timer);
    };
  }, [latestOrder, createOrder]);

  const openUpiApp = async (
    provider: "gpay" | "phonepe" | "paytm" | "any"
  ) => {
    const upiUri = latestOrder?.upiPaymentUri;
    if (!upiUri) return;

    setPaymentLinkError("");
    const query = upiUri.split("?")[1] ?? "";
    const providerUri =
      provider === "gpay"
        ? `tez://upi/pay?${query}`
        : provider === "phonepe"
          ? `phonepe://pay?${query}`
          : provider === "paytm"
            ? `paytmmp://pay?${query}`
            : upiUri;
    const candidates = providerUri === upiUri
      ? [upiUri]
      : [providerUri, upiUri];

    for (const candidate of candidates) {
      try {
        await Linking.openURL(candidate);
        return;
      } catch {
        continue;
      }
    }

    setPaymentLinkError(
      "No UPI app opened. Install a UPI app or scan the QR code with another phone."
    );
  };

  const submitPaymentClaim = async () => {
    if (
      !latestOrder?.id ||
      !latestOrder.paymentConfirmationToken ||
      claimingPayment
    ) {
      return;
    }

    setClaimingPayment(true);
    setClaimError("");
    try {
      const claim = await submitUpiPaymentClaim(
        latestOrder.id,
        latestOrder.paymentConfirmationToken,
        utr
      );
      createOrder({
        ...latestOrder,
        paymentStatus: claim.paymentStatus,
        paymentClaimedAt: claim.paymentClaimedAt,
        utr: claim.utr,
      });
    } catch (error) {
      setClaimError(
        error instanceof Error
          ? error.message
          : "Unable to submit your payment confirmation."
      );
    } finally {
      setClaimingPayment(false);
    }
  };

  const printReceipt = async (paperSize: InvoicePaperSize) => {
    if (!latestOrder) return;

    setPrintError("");
    const html = buildOrderReceiptHtml(latestOrder, brand, paperSize);

    try {
      if (Platform.OS === "web") {
        const printWindow = window.open("");
        if (!printWindow) {
          throw new Error("Allow pop-ups to print or save this receipt.");
        }

        printWindow.opener = null;
        printWindow.onload = () => {
          printWindow.focus();
          printWindow.print();
        };
        printWindow.document.open();
        printWindow.document.write(html);
        printWindow.document.close();
        return;
      }

      await Print.printAsync({ html });
    } catch (error) {
      setPrintError(
        error instanceof Error
          ? error.message
          : "Unable to open the receipt for printing."
      );
    }
  };

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView contentContainerStyle={styles.scrollContent}>
      <View style={styles.card}>
        <BrandBanner
          style={styles.banner}
          contentFit="cover"
          accessibilityLabel="MSP Products and Publishing header banner"
        />
        <Image
          source={brandConfig.assets.logo}
          style={styles.logo}
          contentFit="contain"
          accessibilityLabel="MSP Products and Publishing logo"
        />
        <Text style={styles.brandName}>{brand.name}</Text>
        <Text style={styles.badge}>{isPendingUpiPayment ? "⏳" : "✅"}</Text>
        <Text style={styles.title}>
          {isPendingUpiPayment
            ? "Order received — payment pending"
            : "Order placed successfully"}
        </Text>
        <Text style={styles.subtitle}>
          {isPendingUpiPayment
            ? "Pay the merchant directly with UPI. The restaurant will confirm your order after verifying the payment."
            : latestOrder
            ? deliveryStatusLabels[latestOrder.status]
            : "Your order has been received by the kitchen."}
        </Text>

        <View style={styles.amountBox}>
          <Text style={styles.amountLabel}>
            {isPendingUpiPayment
              ? "Amount to pay"
              : latestOrder?.paymentMode === "cash_on_delivery"
                ? "Amount to collect"
                : "Total"}
          </Text>
          <Text style={styles.amountValue}>
            ₹{Number.isFinite(amountDue) ? amountDue.toFixed(2) : "0.00"}
          </Text>
        </View>

        {isPendingUpiPayment && latestOrder?.upiPaymentUri ? (
          <View style={styles.paymentPanel}>
            <Text style={styles.paymentTitle}>Pay directly to the merchant</Text>
            <Text style={styles.paymentDescription}>
              Scan this QR from another phone, or open a UPI app on this device.
            </Text>
            <View style={styles.qrContainer}>
              <QRCode
                value={latestOrder.upiPaymentUri}
                size={220}
                ecl="H"
                color="#111827"
                backgroundColor="#ffffff"
              />
            </View>
            <Text style={styles.upiReference}>Order reference: {latestOrder.id}</Text>
            {latestOrder.upiPayeeName ? (
              <Text style={styles.upiReference}>
                Payee: {latestOrder.upiPayeeName}
                {latestOrder.upiId ? ` · ${latestOrder.upiId}` : ""}
              </Text>
            ) : null}
            <View style={styles.upiButtons}>
              {([
                ["gpay", "Pay via GPay"],
                ["phonepe", "Pay via PhonePe"],
                ["paytm", "Pay via Paytm"],
                ["any", "Any UPI App"],
              ] as const).map(([provider, label]) => (
                <TouchableOpacity
                  accessibilityRole="button"
                  key={provider}
                  style={styles.upiButton}
                  onPress={() => void openUpiApp(provider)}
                >
                  <Text style={styles.upiButtonText}>{label}</Text>
                </TouchableOpacity>
              ))}
            </View>
            {paymentLinkError ? (
              <Text accessibilityRole="alert" style={styles.claimError}>
                {paymentLinkError}
              </Text>
            ) : null}
            <Text style={styles.utrLabel}>UPI UTR / transaction reference (optional)</Text>
            <TextInput
              accessibilityLabel="12-digit UPI UTR or transaction reference"
              style={styles.utrInput}
              value={utr}
              onChangeText={(value) => {
                setUtr(value.replace(/\D/g, "").slice(0, 12));
                setClaimError("");
              }}
              placeholder="12-digit reference"
              placeholderTextColor={ThemeTokens.textMuted}
              keyboardType="number-pad"
              maxLength={12}
            />
            {latestOrder.paymentClaimedAt ? (
              <Text style={styles.paymentWaiting}>
                Payment confirmation submitted. The restaurant will verify it before confirming the order.
              </Text>
            ) : null}
            <TouchableOpacity
              accessibilityRole="button"
              style={[
                styles.claimButton,
                claimingPayment && styles.claimButtonDisabled,
              ]}
              onPress={() => void submitPaymentClaim()}
              disabled={
                claimingPayment ||
                !latestOrder.paymentConfirmationToken ||
                (utr.length > 0 && utr.length !== 12)
              }
            >
              <Text style={styles.claimButtonText}>
                {claimingPayment
                  ? "Submitting..."
                  : latestOrder.paymentClaimedAt
                    ? "Update Payment Details"
                    : "I Have Paid"}
              </Text>
            </TouchableOpacity>
            {claimError ? (
              <Text accessibilityRole="alert" style={styles.claimError}>
                {claimError}
              </Text>
            ) : null}
          </View>
        ) : null}

        {latestOrder ? (
          <View style={styles.receipt}>
            <Text style={styles.receiptBusiness}>{brand.name}</Text>
            {brand.displayPhone ? (
              <Text style={styles.receiptMeta}>Phone: {brand.displayPhone}</Text>
            ) : null}
            {brand.supportEmail ? (
              <Text style={styles.receiptMeta}>Email: {brand.supportEmail}</Text>
            ) : null}
            <Text style={styles.receiptTitle}>Order receipt #{latestOrder.id}</Text>
            {latestOrder.customerName ? (
              <Text style={styles.receiptMeta}>{latestOrder.customerName}</Text>
            ) : null}
            {latestOrder.phone ? (
              <Text style={styles.receiptMeta}>{latestOrder.phone}</Text>
            ) : null}
            {latestOrder.items?.map((item, index) => (
              <View key={`${item.name}-${index}`}>
                <View style={styles.receiptRow}>
                  <Text style={styles.receiptItem}>
                    {item.quantity} × {item.name}
                    {item.gstApplicable && item.gstRate
                      ? ` · GST ${item.gstRate}%`
                      : ""}
                  </Text>
                  <Text style={styles.receiptItemTotal}>
                    ₹{(item.total ?? item.price * item.quantity).toFixed(2)}
                  </Text>
                </View>
                {item.customizationSummary ? (
                  <Text style={styles.receiptMeta}>{item.customizationSummary}</Text>
                ) : null}
                {item.specialInstructions ? (
                  <Text style={styles.receiptMeta}>Note: {item.specialInstructions}</Text>
                ) : null}
              </View>
            ))}
            {latestOrder.deliveryFee && latestOrder.deliveryFee > 0 ? (
              <View style={styles.receiptRow}>
                <Text style={styles.receiptMeta}>Delivery fee</Text>
                <Text style={styles.receiptItemTotal}>
                  ₹{latestOrder.deliveryFee.toFixed(2)}
                </Text>
              </View>
            ) : null}
            {calculateInclusiveGstBreakdown(latestOrder).map((tax) => (
              <View key={tax.rate} style={styles.receiptRow}>
                <Text style={styles.receiptMeta}>
                  GST included @ {tax.rate}% (taxable ₹{tax.taxableAmount.toFixed(2)})
                </Text>
                <Text style={styles.receiptItemTotal}>₹{tax.taxAmount.toFixed(2)}</Text>
              </View>
            ))}
            {brand.gstin ? (
              <Text style={styles.receiptMeta}>GSTIN: {brand.gstin}</Text>
            ) : null}
            {brand.invoiceFooterNote ? (
              <Text style={styles.receiptNote}>{brand.invoiceFooterNote}</Text>
            ) : null}
            <View style={styles.printActions}>
              <TouchableOpacity
                accessibilityRole="button"
                style={styles.printButton}
                onPress={() => void printReceipt("a4")}
              >
                <Text style={styles.printButtonText}>Print / Save A4 PDF</Text>
              </TouchableOpacity>
              <TouchableOpacity
                accessibilityRole="button"
                style={styles.printButton}
                onPress={() => void printReceipt("thermal")}
              >
                <Text style={styles.printButtonText}>Print 80 mm receipt</Text>
              </TouchableOpacity>
            </View>
            {printError ? (
              <Text accessibilityRole="alert" style={styles.printError}>
                {printError}
              </Text>
            ) : null}
          </View>
        ) : null}

        {latestOrder ? (
          <WhatsAppActionButton
            label="Send Order Details on WhatsApp"
            message={buildOrderWhatsAppMessage(
              latestOrder,
              brand.name,
              brand.whatsappOrderGreeting
            )}
            style={styles.whatsappButton}
          />
        ) : null}

        <TouchableOpacity
          style={styles.button}
          onPress={() => router.replace("/(tabs)")}
        >
          <Text style={styles.buttonText}>Back to Menu</Text>
        </TouchableOpacity>
      </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: ThemeTokens.background,
    paddingHorizontal: 24,
  },
  scrollContent: {
    flexGrow: 1,
    justifyContent: "center",
    paddingVertical: 24,
  },
  card: {
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.xl,
    padding: 24,
    alignItems: "center",
    overflow: "hidden",
    ...Shadows.lg,
  },
  banner: {
    width: "100%",
    height: 88,
    marginHorizontal: -24,
    marginTop: -24,
    marginBottom: 16,
  },
  logo: {
    width: 150,
    height: 75,
  },
  brandName: {
    color: ThemeTokens.primary,
    fontSize: 14,
    fontWeight: "800",
    textAlign: "center",
    marginTop: 6,
  },
  badge: {
    fontSize: 56,
    marginBottom: 12,
  },
  title: {
    fontSize: 26,
    fontWeight: "800",
    color: ThemeTokens.text,
    textAlign: "center",
  },
  subtitle: {
    fontSize: 14,
    color: ThemeTokens.textMuted,
    textAlign: "center",
    marginTop: 10,
    lineHeight: 22,
  },
  amountBox: {
    width: "100%",
    backgroundColor: ThemeTokens.primarySoft,
    borderRadius: Radius.md,
    padding: 18,
    marginTop: 24,
    alignItems: "center",
  },
  amountLabel: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    fontWeight: "700",
    letterSpacing: 0.5,
    textTransform: "uppercase",
  },
  amountValue: {
    color: ThemeTokens.primary,
    fontSize: 30,
    fontWeight: "800",
    marginTop: 6,
  },
  paymentPanel: {
    width: "100%",
    marginTop: 16,
    padding: 16,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    borderRadius: Radius.md,
    alignItems: "center",
  },
  paymentTitle: {
    color: ThemeTokens.text,
    fontSize: 17,
    fontWeight: "800",
    textAlign: "center",
  },
  paymentDescription: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    lineHeight: 18,
    textAlign: "center",
    marginTop: 6,
  },
  qrContainer: {
    padding: 12,
    marginTop: 14,
    backgroundColor: "#ffffff",
    borderRadius: Radius.sm,
  },
  upiReference: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    marginTop: 10,
  },
  upiButtons: {
    width: "100%",
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 8,
    marginTop: 14,
  },
  upiButton: {
    minHeight: 42,
    flexGrow: 1,
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 10,
    borderWidth: 1,
    borderColor: ThemeTokens.primary,
    borderRadius: Radius.sm,
  },
  upiButtonText: {
    color: ThemeTokens.primary,
    fontSize: 12,
    fontWeight: "800",
  },
  utrLabel: {
    alignSelf: "flex-start",
    color: ThemeTokens.text,
    fontSize: 12,
    fontWeight: "700",
    marginTop: 16,
    marginBottom: 6,
  },
  utrInput: {
    width: "100%",
    minHeight: 46,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    borderRadius: Radius.sm,
    paddingHorizontal: 12,
    color: ThemeTokens.text,
    fontSize: 14,
  },
  claimButton: {
    width: "100%",
    minHeight: 46,
    alignItems: "center",
    justifyContent: "center",
    marginTop: 10,
    backgroundColor: ThemeTokens.primary,
    borderRadius: Radius.sm,
  },
  claimButtonDisabled: {
    opacity: 0.6,
  },
  claimButtonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 13,
    fontWeight: "800",
  },
  claimError: {
    color: ThemeTokens.danger,
    fontSize: 12,
    textAlign: "center",
    marginTop: 8,
  },
  paymentWaiting: {
    color: ThemeTokens.text,
    fontSize: 12,
    textAlign: "center",
    marginTop: 10,
  },
  receipt: {
    width: "100%",
    marginTop: 20,
    padding: 14,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    borderRadius: Radius.md,
  },
  receiptTitle: {
    color: ThemeTokens.text,
    fontSize: 16,
    fontWeight: "800",
    marginBottom: 8,
  },
  receiptBusiness: {
    color: ThemeTokens.primary,
    fontSize: 14,
    fontWeight: "800",
    marginBottom: 4,
  },
  receiptMeta: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    marginBottom: 5,
  },
  receiptRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    gap: 8,
    paddingVertical: 7,
    borderBottomWidth: 1,
    borderBottomColor: ThemeTokens.border,
  },
  receiptItem: {
    flex: 1,
    color: ThemeTokens.text,
    fontSize: 12,
  },
  receiptItemTotal: {
    color: ThemeTokens.text,
    fontSize: 12,
    fontWeight: "700",
  },
  receiptNote: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    marginTop: 10,
  },
  printActions: {
    gap: 8,
    marginTop: 12,
  },
  printButton: {
    minHeight: 44,
    alignItems: "center",
    justifyContent: "center",
    borderRadius: Radius.md,
    borderWidth: 1,
    borderColor: ThemeTokens.primary,
    paddingHorizontal: 12,
  },
  printButtonText: {
    color: ThemeTokens.primary,
    fontSize: 13,
    fontWeight: "800",
  },
  printError: {
    color: ThemeTokens.danger,
    fontSize: 12,
    marginTop: 8,
  },
  button: {
    backgroundColor: ThemeTokens.primary,
    width: "100%",
    height: 52,
    borderRadius: Radius.md,
    justifyContent: "center",
    alignItems: "center",
    marginTop: 14,
  },
  whatsappButton: {
    width: "100%",
    marginTop: 14,
  },
  buttonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 16,
    fontWeight: "800",
  },
});
