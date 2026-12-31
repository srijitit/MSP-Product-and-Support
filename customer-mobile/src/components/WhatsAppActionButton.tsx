import { Ionicons } from "@expo/vector-icons";
import { useState } from "react";
import {
  Platform,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
  type StyleProp,
  type ViewStyle,
} from "react-native";
import { Radius, ThemeTokens } from "../constants/theme";
import { useBrand } from "../context/BrandContext";
import { openExternalUrl } from "../services/external-links";
import { buildWhatsAppUrl } from "../services/whatsapp";

type WhatsAppActionButtonProps = {
  label: string;
  message: string;
  compact?: boolean;
  floating?: boolean;
  style?: StyleProp<ViewStyle>;
};

export default function WhatsAppActionButton({
  label,
  message,
  compact = false,
  floating = false,
  style,
}: WhatsAppActionButtonProps) {
  const { brand } = useBrand();
  const [feedback, setFeedback] = useState("");
  const url = buildWhatsAppUrl(brand.whatsappNumber, message);

  if (!url) return null;

  const handlePress = async () => {
    setFeedback("");
    try {
      await openExternalUrl(url);
    } catch (error) {
      console.error("Could not open WhatsApp:", error);
      setFeedback("WhatsApp could not be opened. Please try again.");
    }
  };

  return (
    <View
      pointerEvents={floating ? "box-none" : "auto"}
      style={[
        floating && styles.floating,
        compact && styles.compactWrap,
        style,
      ]}
    >
      <TouchableOpacity
        accessibilityRole="link"
        accessibilityLabel={label}
        style={[
          styles.button,
          compact && styles.compactButton,
          floating && styles.floatingButton,
        ]}
        onPress={() => void handlePress()}
      >
        <Ionicons
          name="logo-whatsapp"
          size={floating ? 25 : compact ? 17 : 19}
          color="#FFFFFF"
        />
        {!floating ? (
          <Text style={[styles.buttonText, compact && styles.compactText]}>
            {label}
          </Text>
        ) : null}
      </TouchableOpacity>
      {feedback ? (
        <Text accessibilityLiveRegion="polite" style={styles.feedback}>
          {feedback}
        </Text>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  floating: {
    position: "absolute",
    zIndex: 1000,
    right: 18,
    bottom: Platform.select({ web: 24, default: 96 }),
  },
  button: {
    minHeight: 48,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
    paddingHorizontal: 16,
    borderRadius: Radius.pill,
    backgroundColor: "#168C4B",
  },
  buttonText: {
    color: "#FFFFFF",
    fontSize: 14,
    fontWeight: "800",
  },
  compactWrap: {
    alignSelf: "flex-start",
  },
  compactButton: {
    minHeight: 38,
    paddingHorizontal: 11,
    gap: 5,
  },
  compactText: {
    fontSize: 12,
  },
  floatingButton: {
    width: 58,
    height: 58,
    minHeight: 58,
    paddingHorizontal: 0,
    ...Platform.select({
      web: { boxShadow: "0 3px 12px rgba(0,0,0,0.24)" },
      default: { elevation: 8 },
    }),
  },
  feedback: {
    maxWidth: 240,
    marginTop: 6,
    padding: 8,
    borderRadius: Radius.sm,
    backgroundColor: ThemeTokens.surface,
    color: ThemeTokens.text,
    fontSize: 12,
  },
});
