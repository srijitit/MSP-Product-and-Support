import { router, useLocalSearchParams } from "expo-router";
import { Image } from "expo-image";
import {
    SafeAreaView,
    StyleSheet,
    Text,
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

export default function OrderSuccessScreen() {
  const { brand } = useBrand();
  const params = useLocalSearchParams<{ total?: string }>();
  const total = Number(params.total ?? 0);
  const { latestOrder } = useOrders();

  return (
    <SafeAreaView style={styles.container}>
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
        <Text style={styles.badge}>✅</Text>
        <Text style={styles.title}>Order placed successfully</Text>
        <Text style={styles.subtitle}>
          {latestOrder
            ? deliveryStatusLabels[latestOrder.status]
            : "Your order has been received by the kitchen."}
        </Text>

        <View style={styles.amountBox}>
          <Text style={styles.amountLabel}>Total paid</Text>
          <Text style={styles.amountValue}>₹{Number.isFinite(total) ? total : 0}</Text>
        </View>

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
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: ThemeTokens.background,
    justifyContent: "center",
    paddingHorizontal: 24,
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
