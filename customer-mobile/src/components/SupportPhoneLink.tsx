import { Ionicons } from "@expo/vector-icons";
import { Link } from "expo-router";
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
import { useBrand } from "../context/BrandContext";
import { Radius, ThemeTokens } from "../constants/theme";
import { buildSupportTelUri } from "../services/support-phone";

type SupportPhoneLinkProps = {
  label: string;
  compact?: boolean;
  style?: StyleProp<ViewStyle>;
};

export default function SupportPhoneLink({
  label,
  compact = false,
  style,
}: SupportPhoneLinkProps) {
  const { brand } = useBrand();
  const [feedback, setFeedback] = useState("");
  const supportPhone = brand.supportPhone;
  const displayPhone = brand.displayPhone;
  const telUri = supportPhone ? buildSupportTelUri(supportPhone) : null;

  if (!telUri || !displayPhone) return null;

  const copyPhone = async () => {
    if (Platform.OS !== "web") return;

    try {
      if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(displayPhone);
      } else {
        const input = document.createElement("textarea");
        input.value = displayPhone;
        input.setAttribute("readonly", "");
        input.style.position = "fixed";
        input.style.opacity = "0";
        document.body.appendChild(input);
        let copied = false;
        try {
          input.select();
          copied = document.execCommand("copy");
        } finally {
          document.body.removeChild(input);
        }

        if (!copied) throw new Error("Clipboard copy failed.");
      }

      setFeedback("Number copied.");
    } catch {
      setFeedback("Unable to copy the number.");
    }
  };

  if (compact) {
    return (
      <View>
        <Link href={telUri} asChild>
          <TouchableOpacity
            accessibilityRole="link"
            accessibilityLabel={`${label} at ${displayPhone}`}
            style={StyleSheet.flatten([styles.compactButton, style])}
          >
            <Ionicons name="call-outline" size={17} color={ThemeTokens.primary} />
            <Text style={styles.compactText}>{label}</Text>
          </TouchableOpacity>
        </Link>
        {feedback ? <Text style={styles.feedback}>{feedback}</Text> : null}
      </View>
    );
  }

  return (
    <View style={[styles.row, style]}>
      <Link href={telUri} asChild>
        <TouchableOpacity
          accessibilityRole="link"
          accessibilityLabel={`${label} at ${displayPhone}`}
          style={styles.phoneLink}
        >
          <Ionicons name="call-outline" size={16} color={ThemeTokens.primary} />
          <View>
            <Text style={styles.label}>{label}</Text>
            <Text style={styles.phoneNumber}>{displayPhone}</Text>
          </View>
        </TouchableOpacity>
      </Link>
      {Platform.OS === "web" ? (
        <TouchableOpacity
          accessibilityRole="button"
          accessibilityLabel={`Copy support phone number ${displayPhone}`}
          style={styles.copyButton}
          onPress={() => void copyPhone()}
        >
          <Text style={styles.copyText}>Copy Number</Text>
        </TouchableOpacity>
      ) : null}
      {feedback ? (
        <Text accessibilityLiveRegion="polite" style={styles.feedback}>
          {feedback}
        </Text>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  compactButton: {
    height: 38,
    paddingHorizontal: 10,
    borderRadius: Radius.pill,
    backgroundColor: ThemeTokens.primarySoft,
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
  },
  compactText: {
    color: ThemeTokens.primary,
    fontSize: 12,
    fontWeight: "700",
  },
  row: {
    flexDirection: "row",
    alignItems: "center",
    flexWrap: "wrap",
    gap: 10,
  },
  phoneLink: {
    flexDirection: "row",
    alignItems: "center",
    gap: 7,
    minHeight: 40,
  },
  label: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
    fontWeight: "600",
  },
  phoneNumber: {
    color: ThemeTokens.primary,
    fontSize: 13,
    fontWeight: "800",
  },
  copyButton: {
    minHeight: 36,
    justifyContent: "center",
    paddingHorizontal: 10,
    borderRadius: Radius.sm,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
  },
  copyText: {
    color: ThemeTokens.primary,
    fontSize: 11,
    fontWeight: "800",
  },
  feedback: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
  },
});
