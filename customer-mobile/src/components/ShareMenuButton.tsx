import { Ionicons } from "@expo/vector-icons";
import * as ExpoLinking from "expo-linking";
import { useState } from "react";
import {
  Platform,
  StyleSheet,
  Text,
  TouchableOpacity,
} from "react-native";
import { Radius, ThemeTokens } from "../constants/theme";
import { useBrand } from "../context/BrandContext";
import { openExternalUrl } from "../services/external-links";
import { buildWhatsAppShareUrl } from "../services/whatsapp";

const getMenuUrl = (): string => {
  const configuredUrl = process.env.EXPO_PUBLIC_MENU_URL?.trim();
  if (configuredUrl) return configuredUrl;

  if (Platform.OS === "web" && typeof window !== "undefined") {
    return `${window.location.origin}/`;
  }

  return ExpoLinking.createURL("/");
};

export default function ShareMenuButton() {
  const { brand } = useBrand();
  const [feedback, setFeedback] = useState("");

  const handleShare = async () => {
    setFeedback("");
    const url = getMenuUrl();
    const text = `Explore the menu and order from ${brand.name}.`;
    const message = `${text}\n${url}`;

    if (Platform.OS === "web" && typeof navigator.share === "function") {
      try {
        await navigator.share({ title: brand.name, text, url });
        return;
      } catch (error) {
        if (error instanceof Error && error.name === "AbortError") return;
      }
    }

    try {
      await openExternalUrl(buildWhatsAppShareUrl(message));
    } catch (error) {
      console.error("Could not share the menu:", error);
      setFeedback("Menu sharing could not be opened. Please try again.");
    }
  };

  return (
    <>
      <TouchableOpacity
        accessibilityRole="button"
        accessibilityLabel="Share menu on WhatsApp"
        style={styles.button}
        onPress={() => void handleShare()}
      >
        <Ionicons name="share-social-outline" size={18} color={ThemeTokens.primary} />
        <Text style={styles.text}>Share Menu</Text>
      </TouchableOpacity>
      {feedback ? (
        <Text accessibilityLiveRegion="polite" style={styles.feedback}>
          {feedback}
        </Text>
      ) : null}
    </>
  );
}

const styles = StyleSheet.create({
  button: {
    minHeight: 42,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
    paddingHorizontal: 14,
    borderRadius: Radius.pill,
    borderWidth: 1,
    borderColor: ThemeTokens.primary,
    backgroundColor: ThemeTokens.surface,
  },
  text: {
    color: ThemeTokens.primary,
    fontSize: 13,
    fontWeight: "800",
  },
  feedback: {
    marginTop: 6,
    color: ThemeTokens.textMuted,
    fontSize: 12,
    textAlign: "center",
  },
});
