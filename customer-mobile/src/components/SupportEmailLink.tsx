import { Ionicons } from "@expo/vector-icons";
import * as Clipboard from "expo-clipboard";
import { Link } from "expo-router";
import { useState } from "react";
import {
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
  type StyleProp,
  type ViewStyle,
} from "react-native";
import { Radius, ThemeTokens } from "../constants/theme";
import { useBrand } from "../context/BrandContext";

type SupportEmailLinkProps = {
  label: string;
  style?: StyleProp<ViewStyle>;
};

export default function SupportEmailLink({
  label,
  style,
}: SupportEmailLinkProps) {
  const { brand } = useBrand();
  const [feedback, setFeedback] = useState("");
  const email = brand.supportEmail;

  if (!email) return null;

  const copyEmail = async () => {
    try {
      await Clipboard.setStringAsync(email);
      setFeedback("Email copied.");
    } catch {
      setFeedback("Unable to copy the email address.");
    }
  };

  return (
    <View style={[styles.container, style]}>
      <Link href={`mailto:${email}`} asChild>
        <TouchableOpacity
          accessibilityRole="link"
          accessibilityLabel={`${label}: ${email}`}
          style={styles.emailLink}
        >
          <Ionicons name="mail-outline" size={16} color={ThemeTokens.primary} />
          <View style={styles.emailTextWrap}>
            <Text style={styles.label}>{label}</Text>
            <Text style={styles.email}>{email}</Text>
          </View>
        </TouchableOpacity>
      </Link>
      <TouchableOpacity
        accessibilityRole="button"
        accessibilityLabel={`Copy support email address ${email}`}
        style={styles.copyButton}
        onPress={() => void copyEmail()}
      >
        <Text style={styles.copyText}>Copy Email</Text>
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
  container: {
    flexDirection: "row",
    alignItems: "center",
    flexWrap: "wrap",
    gap: 10,
  },
  emailLink: {
    minHeight: 40,
    flexDirection: "row",
    alignItems: "center",
    gap: 7,
  },
  emailTextWrap: {
    flexShrink: 1,
  },
  label: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
    fontWeight: "600",
  },
  email: {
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
