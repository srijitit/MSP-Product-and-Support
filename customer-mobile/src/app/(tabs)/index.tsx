import { Ionicons } from "@expo/vector-icons";
import { Image } from "expo-image";
import { router } from "expo-router";
import { useContext, useEffect, useState } from "react";
import {
  Linking,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from "react-native";
import FoodCard from "../../components/FoodCard";
import { MaxContentWidth, Radius, ThemeTokens } from "../../constants/theme";
import { CartContext } from "../../context/CartContext";
import { deliveryStatusLabels, useOrders } from "../../context/OrderContext";
import {
  fetchCategories,
  fetchProducts,
  type CategoryItem,
  type MenuProduct,
} from "../../services/api";

const fallbackCategories: CategoryItem[] = [
  { id: 1, name: "Burgers", icon: "🍔" },
  { id: 2, name: "Biryani & Meals", icon: "🍛" },
  { id: 3, name: "Desserts", icon: "🍰" },
  { id: 4, name: "Drinks", icon: "🥤" },
];

const getCategoryIcon = (category: CategoryItem) => {
  if (category.icon && category.icon.trim().length <= 3) {
    return category.icon;
  }

  return category.name.trim().slice(0, 1).toUpperCase() || "#";
};

export default function HomeScreen() {
  const cart = useContext(CartContext);
  const { latestOrder } = useOrders();
  const [categories, setCategories] = useState<CategoryItem[]>([]);
  const [products, setProducts] = useState<MenuProduct[]>([]);

  useEffect(() => {
    let isMounted = true;

    const loadData = async () => {
      const [loadedCategories, loadedProducts] = await Promise.all([
        fetchCategories(),
        fetchProducts(),
      ]);

      if (!isMounted) return;
      setCategories(loadedCategories);
      setProducts(loadedProducts);
    };

    void loadData();

    return () => {
      isMounted = false;
    };
  }, []);

  const cartCount =
    cart?.cartItems.reduce((total, item) => total + item.quantity, 0) ?? 0;
  const visibleCategories =
    categories.length > 0 ? categories : fallbackCategories;

  const openSupport = () => {
    void Linking.openURL("https://wa.me/917596810622");
  };

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
      >
        <View style={styles.header}>
          <View style={styles.headerInner}>
            <View style={styles.topRow}>
              <TouchableOpacity
                accessibilityRole="button"
                accessibilityLabel="Change delivery location"
                style={styles.locationPill}
                activeOpacity={0.85}
              >
                <Ionicons name="location-outline" size={17} color={ThemeTokens.primary} />
                <Text style={styles.locationText} numberOfLines={1}>
                  Deliver to: Salt Lake, Sector V, Kolkata
                </Text>
                <Ionicons name="chevron-down" size={15} color={ThemeTokens.textMuted} />
              </TouchableOpacity>

              <View style={styles.headerActions}>
                <TouchableOpacity
                  accessibilityRole="button"
                  accessibilityLabel="View order notifications"
                  style={styles.iconButton}
                  onPress={() => router.push("/order-status")}
                >
                  <Ionicons name="notifications-outline" size={21} color={ThemeTokens.primary} />
                  <View style={styles.notificationDot} />
                </TouchableOpacity>
                <TouchableOpacity
                  accessibilityRole="button"
                  accessibilityLabel="Contact support on WhatsApp"
                  style={styles.supportButton}
                  onPress={openSupport}
                >
                  <Ionicons name="call-outline" size={17} color={ThemeTokens.primary} />
                  <Text style={styles.supportText}>Support</Text>
                </TouchableOpacity>
              </View>
            </View>

            <View style={styles.brandRow}>
              <View style={styles.logoContainer}>
                <Image
                  source={require("../../../assets/images/restaurant-logo.jpeg")}
                  style={styles.logo}
                  contentFit="cover"
                  accessibilityLabel="MSP Products and Publishing logo"
                />
              </View>
              <View style={styles.brandText}>
                <Text style={styles.brandName}>MSP PRODUCTS &amp; PUBLISHING</Text>
                <Text style={styles.brandTagline}>
                  Come, Ask, Order and Celebrate
                </Text>
              </View>
            </View>

            <View style={styles.contactRow}>
              <Text style={styles.contactText} numberOfLines={1}>
                mspproductsandpublishing2025@gmail.com
              </Text>
              <Text style={styles.contactSeparator}> | </Text>
              <Text style={styles.contactText} numberOfLines={1}>
                WhatsApp: 7596810622
              </Text>
            </View>

            <TouchableOpacity
              accessibilityRole="button"
              accessibilityLabel="Search food, drinks, desserts and sweets"
              style={styles.searchContainer}
              activeOpacity={0.9}
              onPress={() => router.push("/(tabs)/search")}
            >
              <Ionicons name="search" size={21} color={ThemeTokens.textMuted} />
              <Text style={styles.searchPlaceholder} numberOfLines={1}>
                Search food, drinks, desserts, sweets...
              </Text>
              <Ionicons name="options-outline" size={20} color={ThemeTokens.textMuted} />
            </TouchableOpacity>
          </View>
        </View>

        <View style={styles.orderCard}>
          <TouchableOpacity
            accessibilityRole="button"
            accessibilityLabel="View order status"
            style={styles.orderMain}
            activeOpacity={0.85}
            onPress={() => router.push("/order-status")}
          >
            <View style={styles.orderIcon}>
              <Ionicons name="cube-outline" size={25} color={ThemeTokens.primary} />
            </View>
            <View style={styles.orderContent}>
              <Text style={styles.orderTitle} numberOfLines={1}>
                {latestOrder
                  ? `Order Status: ${deliveryStatusLabels[latestOrder.status]} | Total ₹${latestOrder.total}`
                  : "No active order yet"}
              </Text>
              <Text style={styles.orderSubtitle} numberOfLines={1}>
                {latestOrder?.estimatedTime
                  ? `Delivery details: ${latestOrder.estimatedTime}`
                  : "Your delivery updates will appear here"}
              </Text>
            </View>
          </TouchableOpacity>

          <TouchableOpacity
            accessibilityRole="button"
            accessibilityLabel="View order history"
            style={styles.reorderButton}
            onPress={() => router.push("/order-history")}
          >
            <Text style={styles.reorderText}>Reorder</Text>
          </TouchableOpacity>
        </View>

        <View style={styles.categorySection}>
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={styles.categoryScrollContent}
          >
            {visibleCategories.map((category) => (
              <TouchableOpacity
                key={category.id || category.name}
                accessibilityRole="button"
                accessibilityLabel={`Browse ${category.name}`}
                style={styles.categoryChip}
                activeOpacity={0.85}
                onPress={() => router.push("/(tabs)/search")}
              >
                <Text style={styles.categoryIcon}>{getCategoryIcon(category)}</Text>
                <Text style={styles.categoryName} numberOfLines={1}>
                  {category.name}
                </Text>
              </TouchableOpacity>
            ))}
          </ScrollView>
        </View>

        <View style={styles.section}>
          <View style={styles.sectionHeader}>
            <Text style={styles.sectionTitle}>Popular Near You</Text>
            <TouchableOpacity
              accessibilityRole="button"
              accessibilityLabel="See all popular products"
              onPress={() => router.push("/(tabs)/search")}
            >
              <View style={styles.seeAllRow}>
                <Text style={styles.seeAll}>See All</Text>
                <Ionicons name="arrow-forward" size={16} color={ThemeTokens.primary} />
              </View>
            </TouchableOpacity>
          </View>

          {products.length === 0 ? (
            <View style={styles.emptyState}>
              <Ionicons name="restaurant-outline" size={34} color={ThemeTokens.primary} />
              <Text style={styles.emptyStateText}>No products available right now</Text>
            </View>
          ) : (
            products.map((product) => (
              <FoodCard
                key={product.id}
                id={product.id}
                name={product.name}
                description={product.description || "Fresh and tasty"}
                price={String(product.price)}
                image={String(product.image ?? "")}
                rating={String(product.rating ?? "4.5")}
              />
            ))
          )}
        </View>

        {cartCount > 0 && (
          <TouchableOpacity
            accessibilityRole="button"
            accessibilityLabel={`View cart with ${cartCount} items`}
            style={styles.cartInfo}
            onPress={() => router.push("/(tabs)/cart")}
          >
            <Ionicons name="cart-outline" size={18} color={ThemeTokens.primary} />
            <Text style={styles.cartInfoText}>
              {cartCount} item{cartCount > 1 ? "s" : ""} added to cart
            </Text>
          </TouchableOpacity>
        )}

        <View style={styles.bottomSpacer} />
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
    paddingBottom: 24,
  },
  header: {
    backgroundColor: ThemeTokens.surface,
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 18,
    borderBottomWidth: 1,
    borderBottomColor: ThemeTokens.border,
  },
  headerInner: {
    width: "100%",
    maxWidth: MaxContentWidth,
    alignSelf: "center",
  },
  topRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
  },
  locationPill: {
    flex: 1,
    minWidth: 0,
    height: 38,
    paddingHorizontal: 10,
    borderRadius: Radius.pill,
    backgroundColor: ThemeTokens.primarySoft,
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
  },
  locationText: {
    flex: 1,
    color: ThemeTokens.text,
    fontSize: 12,
    fontWeight: "700",
  },
  headerActions: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  iconButton: {
    width: 38,
    height: 38,
    borderRadius: Radius.pill,
    backgroundColor: ThemeTokens.primarySoft,
    alignItems: "center",
    justifyContent: "center",
  },
  notificationDot: {
    position: "absolute",
    right: 7,
    top: 6,
    width: 7,
    height: 7,
    borderRadius: 999,
    backgroundColor: ThemeTokens.primary,
  },
  supportButton: {
    height: 38,
    paddingHorizontal: 10,
    borderRadius: Radius.pill,
    backgroundColor: ThemeTokens.primarySoft,
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
  },
  supportText: {
    color: ThemeTokens.primary,
    fontSize: 12,
    fontWeight: "700",
  },
  brandRow: {
    flexDirection: "row",
    alignItems: "center",
    marginTop: 16,
    gap: 12,
  },
  logoContainer: {
    width: 58,
    height: 58,
    borderRadius: Radius.md,
    overflow: "hidden",
    backgroundColor: ThemeTokens.surface,
  },
  logo: {
    width: "100%",
    height: "100%",
  },
  brandText: {
    flex: 1,
  },
  brandName: {
    color: ThemeTokens.primary,
    fontFamily: "PlayfairDisplay_700Bold",
    fontSize: 18,
    fontWeight: "700",
    letterSpacing: 0.15,
  },
  brandTagline: {
    color: ThemeTokens.secondary,
    fontFamily: "PlayfairDisplay_600SemiBold_Italic",
    fontSize: 12,
    fontStyle: "italic",
    fontWeight: "600",
    marginTop: 3,
  },
  contactRow: {
    flexDirection: "row",
    alignItems: "center",
    marginTop: 12,
  },
  contactText: {
    flexShrink: 1,
    color: ThemeTokens.textMuted,
    fontSize: 10,
  },
  contactSeparator: {
    color: ThemeTokens.textMuted,
    fontSize: 10,
  },
  searchContainer: {
    height: 50,
    marginTop: 14,
    paddingHorizontal: 14,
    borderRadius: Radius.pill,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  searchPlaceholder: {
    flex: 1,
    color: ThemeTokens.textMuted,
    fontSize: 13,
  },
  orderCard: {
    alignSelf: "stretch",
    maxWidth: MaxContentWidth,
    marginHorizontal: 16,
    marginTop: 16,
    padding: 12,
    borderRadius: Radius.md,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
    flexDirection: "row",
    alignItems: "center",
  },
  orderMain: {
    flex: 1,
    minWidth: 0,
    flexDirection: "row",
    alignItems: "center",
  },
  orderIcon: {
    width: 44,
    height: 44,
    borderRadius: Radius.sm,
    backgroundColor: ThemeTokens.primarySoft,
    alignItems: "center",
    justifyContent: "center",
  },
  orderContent: {
    flex: 1,
    minWidth: 0,
    marginLeft: 10,
  },
  orderTitle: {
    color: ThemeTokens.text,
    fontSize: 13,
    fontWeight: "800",
  },
  orderSubtitle: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
    marginTop: 4,
  },
  reorderButton: {
    height: 36,
    paddingHorizontal: 13,
    borderRadius: Radius.sm,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
    alignItems: "center",
    justifyContent: "center",
    marginLeft: 8,
  },
  reorderText: {
    color: ThemeTokens.text,
    fontSize: 12,
    fontWeight: "700",
  },
  categorySection: {
    marginTop: 18,
  },
  categoryScrollContent: {
    paddingHorizontal: 16,
    gap: 8,
  },
  categoryChip: {
    height: 38,
    paddingHorizontal: 12,
    borderRadius: Radius.pill,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
  },
  categoryIcon: {
    fontSize: 16,
  },
  categoryName: {
    color: ThemeTokens.text,
    fontSize: 12,
    fontWeight: "700",
  },
  section: {
    width: "100%",
    maxWidth: MaxContentWidth,
    alignSelf: "center",
    marginTop: 22,
    paddingHorizontal: 16,
  },
  sectionHeader: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 12,
  },
  sectionTitle: {
    color: ThemeTokens.primary,
    fontSize: 21,
    fontWeight: "800",
  },
  seeAllRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
  },
  seeAll: {
    color: ThemeTokens.primary,
    fontSize: 13,
    fontWeight: "700",
  },
  emptyState: {
    minHeight: 120,
    borderRadius: Radius.md,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
  },
  emptyStateText: {
    color: ThemeTokens.textMuted,
    fontSize: 13,
  },
  cartInfo: {
    alignSelf: "stretch",
    maxWidth: MaxContentWidth,
    marginHorizontal: 16,
    marginTop: 12,
    paddingVertical: 11,
    borderRadius: Radius.md,
    backgroundColor: ThemeTokens.primarySoft,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
  },
  cartInfoText: {
    color: ThemeTokens.primary,
    fontSize: 13,
    fontWeight: "700",
  },
  bottomSpacer: {
    height: 24,
  },
});
