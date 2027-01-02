import { Ionicons } from "@expo/vector-icons";
import * as Crypto from "expo-crypto";
import { useRef, useState } from "react";
import {
  KeyboardAvoidingView,
  Modal,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from "react-native";
import { Radius, ThemeTokens } from "../constants/theme";
import SupportPhoneLink from "./SupportPhoneLink";
import SupportEmailLink from "./SupportEmailLink";
import { useBrand } from "../context/BrandContext";
import type { FoodItem } from "../context/CartContext";
import {
  checkoutSchema,
  getCashOnDeliveryEligibility,
  type CheckoutDetails,
  type CheckoutFormValues,
} from "../services/checkout";

type CheckoutField = keyof CheckoutFormValues;
type PaymentMode = "cash_on_delivery" | "upi";

type CheckoutModalProps = {
  visible: boolean;
  initialName: string;
  initialPhone: string;
  initialEmail: string;
  initialAddress: string;
  cartItems: FoodItem[];
  subtotal: number;
  deliveryFee: number;
  total: number;
  onClose: () => void;
  onConfirm: (
    details: CheckoutDetails,
    paymentMode: PaymentMode,
    idempotencyKey: string
  ) => Promise<void>;
};

const emptyErrors: Partial<Record<CheckoutField, string>> = {};

export default function CheckoutModal({
  visible,
  initialName,
  initialPhone,
  initialEmail,
  initialAddress,
  cartItems,
  subtotal,
  deliveryFee,
  total,
  onClose,
  onConfirm,
}: CheckoutModalProps) {
  const { brand } = useBrand();
  const [stage, setStage] = useState<"form" | "summary">("form");
  const [form, setForm] = useState<CheckoutFormValues>({
    name: initialName,
    phone: initialPhone,
    email: initialEmail,
    address: initialAddress,
    landmark: "",
  });
  const [errors, setErrors] =
    useState<Partial<Record<CheckoutField, string>>>(emptyErrors);
  const [details, setDetails] = useState<CheckoutDetails | null>(null);
  const [paymentMode, setPaymentMode] =
    useState<PaymentMode>("cash_on_delivery");
  const [submitting, setSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState<string | null>(null);
  const idempotencyKeyRef = useRef<string | null>(null);
  const codEligibility = getCashOnDeliveryEligibility(
    brand.codEnabled,
    brand.codMaxOrderAmount,
    total
  );
  const effectivePaymentMode: PaymentMode =
    !codEligibility.eligible && brand.upiEnabled
      ? "upi"
      : !brand.upiEnabled && codEligibility.eligible
        ? "cash_on_delivery"
        : paymentMode;
  const canSubmit = effectivePaymentMode === "upi"
    ? brand.upiEnabled
    : codEligibility.eligible;
  const codMaximumLabel = `₹${brand.codMaxOrderAmount.toLocaleString("en-IN", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;

  const updateField = (field: CheckoutField, value: string) => {
    setForm((current) => ({ ...current, [field]: value }));
    setErrors((current) => ({ ...current, [field]: undefined }));
  };

  const handleContinue = () => {
    const parsed = checkoutSchema.safeParse(form);

    if (!parsed.success) {
      const nextErrors: Partial<Record<CheckoutField, string>> = {};

      parsed.error.issues.forEach((issue) => {
        const field = issue.path[0];
        if (
          field === "name" ||
          field === "phone" ||
          field === "email" ||
          field === "address" ||
          field === "landmark"
        ) {
          nextErrors[field] = issue.message;
        }
      });

      setErrors(nextErrors);
      return;
    }

    setDetails(parsed.data);
    setSubmitError(null);
    setStage("summary");
  };

  const handleConfirm = async () => {
    if (!details || submitting || !canSubmit) return;

    setSubmitting(true);
    setSubmitError(null);

    try {
      const idempotencyKey =
        idempotencyKeyRef.current ?? Crypto.randomUUID();
      idempotencyKeyRef.current = idempotencyKey;
      await onConfirm(details, effectivePaymentMode, idempotencyKey);
      idempotencyKeyRef.current = null;
      onClose();
    } catch (error) {
      setSubmitError(
        error instanceof Error
          ? error.message
          : "Unable to place your order. Please try again."
      );
    } finally {
      setSubmitting(false);
    }
  };

  const handleClose = () => {
    if (!submitting) onClose();
  };

  const renderFieldError = (field: CheckoutField) =>
    errors[field] ? (
      <Text style={styles.errorText}>{errors[field]}</Text>
    ) : null;

  return (
    <Modal
      visible={visible}
      animationType="slide"
      transparent
      statusBarTranslucent
      onRequestClose={handleClose}
    >
      <KeyboardAvoidingView
        style={styles.backdrop}
        behavior={Platform.OS === "ios" ? "padding" : undefined}
      >
        <TouchableOpacity
          accessibilityRole="button"
          accessibilityLabel="Close checkout"
          style={styles.backdropButton}
          activeOpacity={1}
          onPress={handleClose}
        />

        <View style={styles.sheet}>
          <View style={styles.handle} />
          <View style={styles.header}>
            <View style={styles.headerText}>
              <Text style={styles.title}>
                {stage === "form" ? "Checkout details" : "Confirm your order"}
              </Text>
              <Text style={styles.subtitle}>
                {stage === "form"
                  ? "Tell us where to deliver your order"
                  : "Review the details before placing your order"}
              </Text>
            </View>
            <TouchableOpacity
              accessibilityRole="button"
              accessibilityLabel="Close"
              style={styles.closeButton}
              onPress={handleClose}
            >
              <Ionicons name="close" size={22} color={ThemeTokens.text} />
            </TouchableOpacity>
          </View>

          <ScrollView
            keyboardShouldPersistTaps="handled"
            showsVerticalScrollIndicator={false}
            contentContainerStyle={styles.content}
          >
            {brand.supportPhone || brand.supportEmail ? (
              <View style={styles.supportBanner}>
                <View style={styles.supportBannerText}>
                  <Text style={styles.supportTitle}>Need help with checkout?</Text>
                  <Text style={styles.supportDescription}>
                    Contact us if you need help placing your order.
                  </Text>
                </View>
                {brand.supportPhone ? <SupportPhoneLink label="Call support" /> : null}
                <SupportEmailLink label="Email support" />
              </View>
            ) : null}
            {stage === "form" ? (
              <>
                <Text style={styles.label}>Customer name</Text>
                <TextInput
                  accessibilityLabel="Customer name"
                  style={[styles.input, errors.name && styles.inputError]}
                  value={form.name}
                  onChangeText={(value) => updateField("name", value)}
                  placeholder="Full name"
                  placeholderTextColor={ThemeTokens.textMuted}
                  autoCapitalize="words"
                  maxLength={80}
                />
                {renderFieldError("name")}

                <Text style={styles.label}>Indian mobile number</Text>
                <TextInput
                  accessibilityLabel="Indian mobile number"
                  style={[styles.input, errors.phone && styles.inputError]}
                  value={form.phone}
                  onChangeText={(value) => updateField("phone", value)}
                  placeholder="10-digit mobile number"
                  placeholderTextColor={ThemeTokens.textMuted}
                  keyboardType="phone-pad"
                  maxLength={14}
                />
                {renderFieldError("phone")}

                <Text style={styles.label}>Email for your receipt (optional)</Text>
                <TextInput
                  accessibilityLabel="Email for your receipt"
                  style={[styles.input, errors.email && styles.inputError]}
                  value={form.email}
                  onChangeText={(value) => updateField("email", value)}
                  placeholder="you@example.com"
                  placeholderTextColor={ThemeTokens.textMuted}
                  keyboardType="email-address"
                  autoCapitalize="none"
                  autoComplete="email"
                  maxLength={254}
                />
                {renderFieldError("email")}

                <Text style={styles.label}>Delivery address</Text>
                <TextInput
                  accessibilityLabel="Delivery address"
                  style={[
                    styles.input,
                    styles.textArea,
                    errors.address && styles.inputError,
                  ]}
                  value={form.address}
                  onChangeText={(value) => updateField("address", value)}
                  placeholder="House, street, area, city and PIN"
                  placeholderTextColor={ThemeTokens.textMuted}
                  multiline
                  maxLength={240}
                />
                {renderFieldError("address")}

                <Text style={styles.label}>Landmark (optional)</Text>
                <TextInput
                  accessibilityLabel="Delivery landmark"
                  style={[styles.input, errors.landmark && styles.inputError]}
                  value={form.landmark}
                  onChangeText={(value) => updateField("landmark", value)}
                  placeholder="Nearby landmark"
                  placeholderTextColor={ThemeTokens.textMuted}
                  maxLength={100}
                />
                {renderFieldError("landmark")}
              </>
            ) : (
              details && (
                <>
                  <View style={styles.summarySection}>
                    <Text style={styles.sectionTitle}>Delivery details</Text>
                    <Text style={styles.summaryText}>{details.name}</Text>
                    <Text style={styles.summaryText}>{details.phone}</Text>
                    <Text style={styles.summaryText}>{details.address}</Text>
                    {details.landmark ? (
                      <Text style={styles.summaryText}>
                        Landmark: {details.landmark}
                      </Text>
                    ) : null}
                  </View>

                  <View style={styles.summarySection}>
                    <Text style={styles.sectionTitle}>Order items</Text>
                    {cartItems.map((item) => (
                      <View
                        key={item.configurationKey ?? item.id}
                        style={styles.itemSummaryRow}
                      >
                        <View style={styles.itemSummaryText}>
                          <Text style={styles.itemName}>
                            {item.quantity} × {item.name}
                          </Text>
                          {item.configuration?.variant ? (
                            <Text style={styles.itemMeta}>
                              {item.configuration.variant.name}
                              {item.configuration.addOns.length > 0
                                ? ` + ${item.configuration.addOns
                                    .map((addOn) => addOn.name)
                                    .join(", ")}`
                                : ""}
                            </Text>
                          ) : null}
                          {item.notes ? (
                            <Text style={styles.itemMeta}>
                              Note: {item.notes}
                            </Text>
                          ) : null}
                        </View>
                        <Text style={styles.itemTotal}>
                          ₹{item.price * item.quantity}
                        </Text>
                      </View>
                    ))}
                  </View>

                  <View style={styles.summarySection}>
                    <View style={styles.billRow}>
                      <Text style={styles.billLabel}>Subtotal</Text>
                      <Text style={styles.billValue}>₹{subtotal}</Text>
                    </View>
                    <View style={styles.billRow}>
                      <Text style={styles.billLabel}>Delivery fee</Text>
                      <Text style={styles.billValue}>₹{deliveryFee}</Text>
                    </View>
                    <View style={styles.divider} />
                    <Text style={styles.paymentLabel}>Payment mode</Text>
                    <TouchableOpacity
                      accessibilityRole="radio"
                      accessibilityState={{
                        checked: effectivePaymentMode === "cash_on_delivery",
                        disabled: !codEligibility.eligible,
                      }}
                      disabled={!codEligibility.eligible}
                      style={[
                        styles.paymentOption,
                        !codEligibility.eligible && styles.paymentOptionDisabled,
                      ]}
                      onPress={() => {
                        if (!codEligibility.eligible) return;
                        idempotencyKeyRef.current = null;
                        setPaymentMode("cash_on_delivery");
                      }}
                    >
                      <Ionicons
                        name={paymentMode === "cash_on_delivery" ? "radio-button-on" : "radio-button-off"}
                        size={20}
                        color={ThemeTokens.primary}
                      />
                      <View style={styles.paymentOptionText}>
                        <Text style={styles.paymentOptionTitle}>Cash on delivery</Text>
                        <Text style={styles.paymentOptionHint}>
                          {codEligibility.eligible
                            ? "Pay when your order arrives"
                            : "Unavailable for this order"}
                        </Text>
                      </View>
                    </TouchableOpacity>
                    {!codEligibility.eligible ? (
                      <Text style={styles.paymentWarning} accessibilityRole="alert">
                        {codEligibility.reason === "exceeds_limit"
                          ? `Cash on Delivery is unavailable above ${codMaximumLabel}. Please choose Direct UPI payment. | ${codMaximumLabel} ছাড়ালে ক্যাশ অন ডেলিভারি হবে না। সরাসরি UPI পেমেন্ট বেছে নিন।`
                          : codEligibility.reason === "disabled"
                            ? "Cash on Delivery is currently unavailable. Please choose Direct UPI payment if available. | ক্যাশ অন ডেলিভারি এখন উপলভ্য নয়। উপলভ্য থাকলে সরাসরি UPI পেমেন্ট বেছে নিন।"
                            : "Your order total must be greater than ₹0.00. | অর্ডারের মোট মূল্য অবশ্যই ₹০.০০-এর বেশি হতে হবে।"}
                      </Text>
                    ) : null}
                    {brand.upiEnabled ? (
                      <TouchableOpacity
                        accessibilityRole="radio"
                        accessibilityState={{ checked: effectivePaymentMode === "upi" }}
                        style={styles.paymentOption}
                        onPress={() => {
                          idempotencyKeyRef.current = null;
                          setPaymentMode("upi");
                        }}
                      >
                        <Ionicons
                          name={paymentMode === "upi" ? "radio-button-on" : "radio-button-off"}
                          size={20}
                          color={ThemeTokens.primary}
                        />
                        <View style={styles.paymentOptionText}>
                          <Text style={styles.paymentOptionTitle}>Direct UPI payment</Text>
                          <Text style={styles.paymentOptionHint}>Pay the merchant directly; order confirms after verification</Text>
                        </View>
                      </TouchableOpacity>
                    ) : null}
                    <View style={styles.billRow}>
                      <Text style={styles.totalLabel}>Total</Text>
                      <Text style={styles.totalValue}>₹{total}</Text>
                    </View>
                  </View>

                  {submitError ? (
                    <Text style={styles.submitError}>{submitError}</Text>
                  ) : null}
                </>
              )
            )}
          </ScrollView>

          <View style={styles.footer}>
            {stage === "form" ? (
              <TouchableOpacity
                accessibilityRole="button"
                style={styles.primaryButton}
                onPress={handleContinue}
              >
                <Text style={styles.primaryButtonText}>Review order</Text>
              </TouchableOpacity>
            ) : (
              <View style={styles.summaryActions}>
                <TouchableOpacity
                  accessibilityRole="button"
                  style={styles.secondaryButton}
                  onPress={() => {
                    idempotencyKeyRef.current = null;
                    setStage("form");
                  }}
                  disabled={submitting}
                >
                  <Text style={styles.secondaryButtonText}>Edit details</Text>
                </TouchableOpacity>
                <TouchableOpacity
                  accessibilityRole="button"
                  style={[
                    styles.primaryButton,
                    styles.confirmButton,
                    submitting && styles.buttonDisabled,
                    !canSubmit && styles.buttonDisabled,
                  ]}
                  onPress={() => void handleConfirm()}
                  disabled={submitting || !canSubmit}
                >
                  <Text style={styles.primaryButtonText}>
                    {submitting
                      ? "Placing order..."
                      : effectivePaymentMode === "upi"
                        ? "Create order & pay via UPI"
                        : "Confirm & place order"}
                  </Text>
                </TouchableOpacity>
              </View>
            )}
          </View>
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    justifyContent: "flex-end",
    backgroundColor: "rgba(0,0,0,0.45)",
  },
  backdropButton: {
    flex: 1,
  },
  sheet: {
    maxHeight: "92%",
    backgroundColor: ThemeTokens.surface,
    borderTopLeftRadius: Radius.lg,
    borderTopRightRadius: Radius.lg,
    paddingHorizontal: 20,
    paddingBottom: 20,
  },
  handle: {
    width: 42,
    height: 4,
    borderRadius: Radius.pill,
    backgroundColor: ThemeTokens.border,
    alignSelf: "center",
    marginTop: 10,
  },
  header: {
    flexDirection: "row",
    alignItems: "center",
    paddingVertical: 16,
  },
  headerText: {
    flex: 1,
  },
  title: {
    color: ThemeTokens.text,
    fontSize: 20,
    fontWeight: "800",
  },
  subtitle: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    marginTop: 4,
  },
  closeButton: {
    width: 36,
    height: 36,
    borderRadius: Radius.pill,
    backgroundColor: ThemeTokens.background,
    alignItems: "center",
    justifyContent: "center",
  },
  content: {
    paddingBottom: 18,
  },
  supportBanner: {
    padding: 13,
    marginBottom: 12,
    borderRadius: Radius.md,
    backgroundColor: ThemeTokens.primarySoft,
    gap: 8,
  },
  supportBannerText: {
    gap: 3,
  },
  supportTitle: {
    color: ThemeTokens.text,
    fontSize: 13,
    fontWeight: "800",
  },
  supportDescription: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
  },
  label: {
    color: ThemeTokens.text,
    fontSize: 13,
    fontWeight: "700",
    marginTop: 12,
    marginBottom: 6,
  },
  input: {
    minHeight: 48,
    borderRadius: Radius.md,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.background,
    color: ThemeTokens.text,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 14,
  },
  textArea: {
    minHeight: 84,
    textAlignVertical: "top",
  },
  inputError: {
    borderColor: ThemeTokens.primary,
  },
  errorText: {
    color: ThemeTokens.primary,
    fontSize: 12,
    marginTop: 5,
  },
  summarySection: {
    borderRadius: Radius.md,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    padding: 14,
    marginBottom: 12,
  },
  sectionTitle: {
    color: ThemeTokens.text,
    fontSize: 14,
    fontWeight: "800",
    marginBottom: 8,
  },
  summaryText: {
    color: ThemeTokens.textMuted,
    fontSize: 13,
    lineHeight: 19,
  },
  itemSummaryRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: ThemeTokens.border,
  },
  itemSummaryText: {
    flex: 1,
    paddingRight: 10,
  },
  itemName: {
    color: ThemeTokens.text,
    fontSize: 13,
    fontWeight: "700",
  },
  itemMeta: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
    marginTop: 3,
  },
  itemTotal: {
    color: ThemeTokens.primary,
    fontSize: 13,
    fontWeight: "800",
  },
  billRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    marginBottom: 8,
  },
  billLabel: {
    color: ThemeTokens.textMuted,
    fontSize: 13,
  },
  billValue: {
    color: ThemeTokens.text,
    fontSize: 13,
    fontWeight: "700",
  },
  paymentLabel: {
    color: ThemeTokens.text,
    fontSize: 13,
    fontWeight: "800",
    marginBottom: 8,
  },
  paymentOption: {
    minHeight: 54,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    paddingVertical: 8,
  },
  paymentOptionDisabled: {
    opacity: 0.62,
  },
  paymentWarning: {
    marginTop: 2,
    marginBottom: 8,
    padding: 10,
    borderRadius: Radius.sm,
    backgroundColor: ThemeTokens.primarySoft,
    color: ThemeTokens.text,
    fontSize: 12,
    lineHeight: 18,
  },
  paymentOptionText: {
    flex: 1,
  },
  paymentOptionTitle: {
    color: ThemeTokens.text,
    fontSize: 13,
    fontWeight: "700",
  },
  paymentOptionHint: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
    marginTop: 2,
  },
  divider: {
    height: 1,
    backgroundColor: ThemeTokens.border,
    marginVertical: 5,
  },
  totalLabel: {
    color: ThemeTokens.text,
    fontSize: 16,
    fontWeight: "800",
  },
  totalValue: {
    color: ThemeTokens.primary,
    fontSize: 17,
    fontWeight: "800",
  },
  submitError: {
    color: ThemeTokens.primary,
    fontSize: 12,
    textAlign: "center",
    marginBottom: 10,
  },
  footer: {
    borderTopWidth: 1,
    borderTopColor: ThemeTokens.border,
    paddingTop: 14,
  },
  primaryButton: {
    height: 52,
    borderRadius: Radius.md,
    backgroundColor: ThemeTokens.primary,
    alignItems: "center",
    justifyContent: "center",
  },
  primaryButtonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 15,
    fontWeight: "800",
  },
  summaryActions: {
    flexDirection: "row",
    gap: 10,
  },
  secondaryButton: {
    height: 52,
    paddingHorizontal: 16,
    borderRadius: Radius.md,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    alignItems: "center",
    justifyContent: "center",
  },
  secondaryButtonText: {
    color: ThemeTokens.text,
    fontSize: 13,
    fontWeight: "700",
  },
  confirmButton: {
    flex: 1,
  },
  buttonDisabled: {
    opacity: 0.65,
  },
});
