import { router } from "expo-router";
import { useState } from "react";
import {
    Alert,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
    TouchableOpacity,
    View,
} from "react-native";
import { useAuth } from "../../context/AuthContext";
import { deliveryStatusLabels, useOrders } from "../../context/OrderContext";
import { loginCustomer, registerCustomer } from "../../services/auth";
import { Radius, Shadows, ThemeTokens } from "../../constants/theme";

const validateEmail = (value: string) => /\S+@\S+\.\S+/.test(value);

const validatePassword = (value: string) => {
  if (!value.trim()) return "Password is required.";
  if (value.length < 8) return "Password must be at least 8 characters long.";
  if (!/[A-Z]/.test(value)) return "Password must contain at least one uppercase letter.";
  if (!/[a-z]/.test(value)) return "Password must contain at least one lowercase letter.";
  if (!/[0-9]/.test(value)) return "Password must contain at least one number.";
  if (!/[^A-Za-z0-9]/.test(value)) return "Password must contain at least one special character.";
  return "";
};

const validatePhone = (value: string) => {
  const digits = value.replace(/\D/g, "");
  if (!value.trim()) return "";
  if (digits.length !== 10) return "Phone number must be exactly 10 digits.";
  return "";
};

const emptyErrors = {
  name: "",
  email: "",
  phone: "",
  address: "",
  password: "",
};

const menuItems = [
  {
    icon: "📦",
    title: "Current Cart",
    subtitle: "Review items before checkout",
  },
  {
    icon: "🧾",
    title: "Order History",
    subtitle: "Your past orders and statuses",
  },
  {
    icon: "📍",
    title: "Delivery Address",
    subtitle: "Manage your addresses",
  },
  {
    icon: "🔔",
    title: "Notifications",
    subtitle: "Manage notification settings",
  },
  {
    icon: "⚙️",
    title: "Settings",
    subtitle: "App settings and preferences",
  },
];

export default function ProfileScreen() {
  const [isLoginMode, setIsLoginMode] = useState(true);
  const [loading, setLoading] = useState(false);
  const { customer, signIn, signOut } = useAuth();
  const { latestOrder } = useOrders();
  const [form, setForm] = useState({
    name: "",
    email: "",
    phone: "",
    address: "",
    password: "",
  });
  const [errors, setErrors] = useState({ ...emptyErrors });

  const handleChange = (key: keyof typeof form, value: string) => {
    setForm((current) => ({ ...current, [key]: value }));

    if (key === "email") {
      setErrors((current) => ({
        ...current,
        email: value.trim() && !validateEmail(value) ? "Please enter a valid email address." : "",
      }));
    }

    if (key === "password") {
      setErrors((current) => ({
        ...current,
        password: validatePassword(value),
      }));
    }

    if (key === "name" && !isLoginMode) {
      setErrors((current) => ({
        ...current,
        name: value.trim() ? "" : "Name is required for signup.",
      }));
    }

    if (key === "phone" && !isLoginMode) {
      setErrors((current) => ({
        ...current,
        phone: validatePhone(value),
      }));
    }

    if (key === "address" && !isLoginMode) {
      setErrors((current) => ({
        ...current,
        address: value.trim() ? "" : "Address is required.",
      }));
    }
  };

  const validateForm = () => {
    const nextErrors = { ...emptyErrors };
    const email = form.email.trim();
    const password = form.password;

    if (!email) {
      nextErrors.email = "Email is required.";
    } else if (!validateEmail(email)) {
      nextErrors.email = "Please enter a valid email address.";
    }

    const passwordError = validatePassword(password);
    if (passwordError) {
      nextErrors.password = passwordError;
    }

    if (!isLoginMode && !form.address.trim()) {
      nextErrors.address = "Address is required.";
    }

    if (!isLoginMode) {
      if (!form.name.trim()) {
        nextErrors.name = "Name is required for signup.";
      }

      const phoneError = validatePhone(form.phone);
      if (phoneError) {
        nextErrors.phone = phoneError;
      }
    }

    setErrors(nextErrors);
    return !Object.values(nextErrors).some(Boolean);
  };

  const handleSubmit = async () => {
    if (!validateForm()) {
      Alert.alert("Please fix the form", "Please correct the highlighted fields before continuing.");
      return;
    }

    const email = form.email.trim();
    const password = form.password;

    setLoading(true);

    try {
      const payload = {
        name: form.name.trim(),
        email,
        phone: form.phone.trim(),
        address: form.address.trim(),
        password,
        password_confirmation: password,
      };

      const result = isLoginMode
        ? await loginCustomer({
            email: payload.email,
            password: payload.password,
          })
        : await registerCustomer(payload);

      const activeCustomer =
        result.customer ?? {
          id: 0,
          name: form.name.trim() || "Customer",
          email: payload.email,
          phone: payload.phone.trim(),
          address: payload.address,
        };

      signIn(activeCustomer);
      setForm({ name: "", email: "", phone: "", address: "", password: "" });
      setErrors({ ...emptyErrors });
      Alert.alert("Success", result.message || "Account saved successfully.");
    } catch (error) {
      Alert.alert(
        "Authentication failed",
        error instanceof Error ? error.message : "Please try again."
      );
    } finally {
      setLoading(false);
    }
  };

  const handleLogout = () => {
    signOut();
    setForm({ name: "", email: "", phone: "", address: "", password: "" });
    setErrors({ ...emptyErrors });
    setIsLoginMode(true);
  };

  const handleMenuPress = (title: string) => {
    if (title === "Current Cart") {
      router.push("/(tabs)/cart");
      return;
    }

    if (title === "Order History") {
      router.push("/order-history");
      return;
    }

    if (title === "Delivery Address") {
      Alert.alert("Delivery Address", customer?.address || "No address saved.");
      return;
    }

    if (title === "Notifications") {
      Alert.alert(
        "Delivery Status",
        latestOrder
          ? deliveryStatusLabels[latestOrder.status]
          : "No active delivery yet."
      );
      return;
    }

    Alert.alert(title, `${title} is not connected yet.`);
  };

  if (customer) {
    return (
      <SafeAreaView style={styles.container}>
        <ScrollView showsVerticalScrollIndicator={false}>
          <View style={styles.header}>
            <Text style={styles.headerTitle}>My Profile</Text>
          </View>

          <View style={styles.profileCard}>
            <View style={styles.avatar}>
              <Text style={styles.avatarText}>👤</Text>
            </View>

            <View style={styles.profileInfo}>
              <Text style={styles.name}>{customer.name}</Text>
              <Text style={styles.email}>{customer.email}</Text>
              {customer.phone ? <Text style={styles.phone}>{customer.phone}</Text> : null}
              {customer.address ? <Text style={styles.address}>{customer.address}</Text> : null}
            </View>
          </View>

          <View style={styles.statsContainer}>
            <View style={styles.statCard}>
              <Text style={styles.statNumber}>✓</Text>
              <Text style={styles.statLabel}>Account</Text>
            </View>

            <View style={styles.statCard}>
              <Text style={styles.statNumber}>{customer.phone ? "✓" : "—"}</Text>
              <Text style={styles.statLabel}>Phone</Text>
            </View>

            <View style={styles.statCard}>
              <Text style={styles.statNumber}>{customer.address ? "✓" : "—"}</Text>
              <Text style={styles.statLabel}>Address</Text>
            </View>
          </View>

          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Account</Text>

            {menuItems.map((item) => (
              <TouchableOpacity
                key={item.title}
                style={styles.menuItem}
                onPress={() => handleMenuPress(item.title)}
              >
                <View style={styles.menuIcon}>
                  <Text style={styles.menuIconText}>{item.icon}</Text>
                </View>

                <View style={styles.menuContent}>
                  <Text style={styles.menuTitle}>{item.title}</Text>
                  <Text style={styles.menuSubtitle} numberOfLines={2}>
                    {item.title === "Delivery Address"
                      ? customer.address || "No address saved"
                      : item.title === "Notifications"
                        ? latestOrder
                          ? deliveryStatusLabels[latestOrder.status]
                          : "No active delivery"
                      : item.subtitle}
                  </Text>
                </View>

                <Text style={styles.arrow}>›</Text>
              </TouchableOpacity>
            ))}
          </View>

          <TouchableOpacity style={styles.logoutButton} onPress={handleLogout}>
            <Text style={styles.logoutText}>🚪 Logout</Text>
          </TouchableOpacity>

          <View style={{ height: 30 }} />
        </ScrollView>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView showsVerticalScrollIndicator={false} contentContainerStyle={styles.authContent}>
        <View style={styles.authCard}>
          <Text style={styles.authTitle}>{isLoginMode ? "Customer Login" : "Create Account"}</Text>
          <Text style={styles.authSubtitle}>
            {isLoginMode
              ? "Sign in to continue your orders."
              : "Create a customer account to start ordering."}
          </Text>

          <View style={styles.modeToggle}>
            <TouchableOpacity
              style={[styles.modeButton, isLoginMode && styles.modeButtonActive]}
              onPress={() => setIsLoginMode(true)}
            >
              <Text style={[styles.modeButtonText, isLoginMode && styles.modeButtonTextActive]}>Login</Text>
            </TouchableOpacity>

            <TouchableOpacity
              style={[styles.modeButton, !isLoginMode && styles.modeButtonActive]}
              onPress={() => setIsLoginMode(false)}
            >
              <Text style={[styles.modeButtonText, !isLoginMode && styles.modeButtonTextActive]}>Sign Up</Text>
            </TouchableOpacity>
          </View>

          {!isLoginMode && (
            <View style={styles.fieldGroup}>
              <Text style={styles.label}>Full name</Text>
              <TextInput
                style={[styles.input, errors.name ? styles.inputError : null]}
                value={form.name}
                onChangeText={(value) => handleChange("name", value)}
                placeholder="Your full name"
                autoCapitalize="words"
              />
              {errors.name ? <Text style={styles.errorText}>{errors.name}</Text> : null}
            </View>
          )}

          {!isLoginMode && (
            <View style={styles.fieldGroup}>
              <Text style={styles.label}>Address</Text>
              <TextInput
                style={[styles.input, errors.address ? styles.inputError : null]}
                value={form.address}
                onChangeText={(value) => handleChange("address", value)}
                placeholder="Your delivery address"
                multiline
              />
              {errors.address ? <Text style={styles.errorText}>{errors.address}</Text> : null}
            </View>
          )}

          <View style={styles.fieldGroup}>
            <Text style={styles.label}>Email</Text>
            <TextInput
              style={[styles.input, errors.email ? styles.inputError : null]}
              value={form.email}
              onChangeText={(value) => handleChange("email", value)}
              placeholder="you@example.com"
              keyboardType="email-address"
              autoCapitalize="none"
            />
            {errors.email ? <Text style={styles.errorText}>{errors.email}</Text> : null}
          </View>

          {!isLoginMode && (
            <View style={styles.fieldGroup}>
              <Text style={styles.label}>Phone</Text>
              <TextInput
                style={[styles.input, errors.phone ? styles.inputError : null]}
                value={form.phone}
                onChangeText={(value) => handleChange("phone", value)}
                placeholder="Phone number"
                keyboardType="phone-pad"
              />
              {errors.phone ? <Text style={styles.errorText}>{errors.phone}</Text> : null}
            </View>
          )}

          <View style={styles.fieldGroup}>
            <Text style={styles.label}>Password</Text>
            <TextInput
              style={[styles.input, errors.password ? styles.inputError : null]}
              value={form.password}
              onChangeText={(value) => handleChange("password", value)}
              placeholder="Enter password"
              secureTextEntry
            />
            {errors.password ? <Text style={styles.errorText}>{errors.password}</Text> : null}
          </View>

          <TouchableOpacity
            style={[styles.submitButton, loading && styles.submitButtonDisabled]}
            onPress={handleSubmit}
            disabled={loading}
          >
            <Text style={styles.submitButtonText}>
              {loading ? "Please wait..." : isLoginMode ? "Login" : "Create Account"}
            </Text>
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
  },
  authContent: {
    flexGrow: 1,
    justifyContent: "center",
    paddingVertical: 24,
  },
  authCard: {
    backgroundColor: ThemeTokens.surface,
    marginHorizontal: 20,
    borderRadius: Radius.xl,
    padding: 22,
    ...Shadows.md,
  },
  authTitle: {
    fontSize: 28,
    fontWeight: "800",
    color: ThemeTokens.text,
  },
  authSubtitle: {
    fontSize: 14,
    color: ThemeTokens.textMuted,
    marginTop: 8,
    lineHeight: 20,
  },
  modeToggle: {
    flexDirection: "row",
    backgroundColor: ThemeTokens.primarySoft,
    borderRadius: Radius.sm,
    padding: 4,
    marginTop: 18,
    marginBottom: 8,
  },
  modeButton: {
    flex: 1,
    paddingVertical: 10,
    borderRadius: Radius.sm,
    alignItems: "center",
  },
  modeButtonActive: {
    backgroundColor: ThemeTokens.primary,
  },
  modeButtonText: {
    color: ThemeTokens.text,
    fontWeight: "700",
    fontSize: 14,
  },
  modeButtonTextActive: {
    color: ThemeTokens.onPrimary,
  },
  fieldGroup: {
    marginTop: 16,
  },
  label: {
    fontSize: 12,
    fontWeight: "700",
    color: ThemeTokens.textMuted,
    marginBottom: 8,
  },
  input: {
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
    borderRadius: 12,
    paddingHorizontal: 14,
    paddingVertical: 12,
    fontSize: 15,
    color: ThemeTokens.text,
  },
  inputError: {
    borderColor: ThemeTokens.danger,
    backgroundColor: ThemeTokens.primarySoft,
  },
  errorText: {
    color: ThemeTokens.danger,
    fontSize: 12,
    marginTop: 6,
    marginLeft: 2,
  },
  submitButton: {
    marginTop: 22,
    backgroundColor: ThemeTokens.primary,
    borderRadius: Radius.sm,
    paddingVertical: 15,
    alignItems: "center",
  },
  submitButtonDisabled: {
    opacity: 0.7,
  },
  submitButtonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 16,
    fontWeight: "800",
  },
  header: {
    paddingHorizontal: 20,
    paddingTop: 20,
    paddingBottom: 15,
  },
  headerTitle: {
    fontSize: 28,
    fontWeight: "bold",
    color: ThemeTokens.text,
  },
  profileCard: {
    backgroundColor: ThemeTokens.surface,
    marginHorizontal: 20,
    borderRadius: 20,
    padding: 18,
    flexDirection: "row",
    alignItems: "center",
  },
  avatar: {
    width: 65,
    height: 65,
    borderRadius: 33,
    backgroundColor: ThemeTokens.primarySoft,
    justifyContent: "center",
    alignItems: "center",
  },
  avatarText: {
    fontSize: 35,
  },
  profileInfo: {
    flex: 1,
    marginLeft: 15,
  },
  name: {
    fontSize: 18,
    fontWeight: "bold",
    color: ThemeTokens.text,
  },
  email: {
    fontSize: 13,
    color: ThemeTokens.textMuted,
    marginTop: 5,
  },
  phone: {
    fontSize: 12,
    color: ThemeTokens.textMuted,
    marginTop: 4,
  },
  address: {
    fontSize: 12,
    color: ThemeTokens.textMuted,
    marginTop: 4,
  },
  statsContainer: {
    flexDirection: "row",
    marginHorizontal: 20,
    marginTop: 20,
    justifyContent: "space-between",
  },
  statCard: {
    width: "31%",
    backgroundColor: ThemeTokens.surface,
    borderRadius: 15,
    paddingVertical: 18,
    alignItems: "center",
  },
  statNumber: {
    fontSize: 20,
    fontWeight: "bold",
    color: ThemeTokens.primary,
  },
  statLabel: {
    fontSize: 12,
    color: ThemeTokens.textMuted,
    marginTop: 5,
  },
  section: {
    marginTop: 30,
    paddingHorizontal: 20,
  },
  sectionTitle: {
    fontSize: 20,
    fontWeight: "bold",
    color: ThemeTokens.text,
    marginBottom: 12,
  },
  menuItem: {
    backgroundColor: ThemeTokens.surface,
    borderRadius: 15,
    padding: 14,
    marginBottom: 10,
    flexDirection: "row",
    alignItems: "center",
  },
  menuIcon: {
    width: 45,
    height: 45,
    backgroundColor: ThemeTokens.primarySoft,
    borderRadius: 12,
    justifyContent: "center",
    alignItems: "center",
  },
  menuIconText: {
    fontSize: 22,
  },
  menuContent: {
    flex: 1,
    marginLeft: 12,
  },
  menuTitle: {
    fontSize: 16,
    fontWeight: "600",
    color: ThemeTokens.text,
  },
  menuSubtitle: {
    fontSize: 12,
    color: ThemeTokens.textMuted,
    marginTop: 3,
  },
  arrow: {
    fontSize: 28,
    color: ThemeTokens.textMuted,
  },
  logoutButton: {
    marginHorizontal: 20,
    marginTop: 25,
    backgroundColor: ThemeTokens.surface,
    padding: 17,
    borderRadius: 15,
    alignItems: "center",
    borderWidth: 1,
    borderColor: ThemeTokens.border,
  },
  logoutText: {
    color: ThemeTokens.primary,
    fontSize: 16,
    fontWeight: "bold",
  },
});