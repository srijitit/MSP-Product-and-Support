import { Image } from "expo-image";
import { router } from "expo-router";
import { useContext, useEffect, useState } from "react";
import FoodCard from "../../components/FoodCard";
import { CartContext } from "../../context/CartContext";
import { deliveryStatusLabels, useOrders } from "../../context/OrderContext";
import {
    fetchCategories,
    fetchProducts,
    type CategoryItem,
    type MenuProduct,
} from "../../services/api";

import {
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TouchableOpacity,
    View,
} from "react-native";
import { Fonts, Radius, Shadows, ThemeTokens } from "../../constants/theme";

export default function HomeScreen() {
  const cart = useContext(CartContext);
  const { latestOrder } = useOrders();
  const [categories, setCategories] = useState<CategoryItem[]>([]);
  const [products, setProducts] = useState<MenuProduct[]>([]);

  useEffect(() => {
    let isMounted = true;

    const loadData = async () => {
      try {
        const [loadedCategories, loadedProducts] = await Promise.all([
          fetchCategories(),
          fetchProducts(),
        ]);

        if (!isMounted) return;

        setCategories(loadedCategories);
        setProducts(loadedProducts);
      } catch {
        if (!isMounted) return;
        setCategories([]);
        setProducts([]);
      }
    };

    loadData();

    return () => {
      isMounted = false;
    };
  }, []);

  const cartCount =
    cart?.cartItems.reduce((total, item) => total + item.quantity, 0) || 0;

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
      >
        <View style={styles.header}>
          <View style={styles.headerTop}>
            <View style={styles.contactInfo}>
              <Text style={styles.contactText} numberOfLines={1}>
                Email: mspproductsandpublishing2025@gmail.com
              </Text>
              <Text style={styles.contactText} numberOfLines={1}>
                Contact: 7596810622 (WhatsApp only)
              </Text>
            </View>

            <TouchableOpacity style={styles.notificationButton} activeOpacity={0.9}>
              <Text style={styles.notificationIcon}>🔔</Text>
              <View style={styles.notificationDot} />
            </TouchableOpacity>
          </View>

          <View style={styles.brandInfo}>
            <View style={styles.logoContainer}>
              <Image
                source={require("../../../assets/images/restaurant-logo.jpeg")}
                style={styles.logo}
                contentFit="cover"
                accessibilityLabel="M&P logo"
              />
            </View>
            <View style={styles.brandText}>
              <Text style={styles.brandName}>Products &amp; Publishing</Text>
              <Text style={styles.brandTagline}>
                Come, Ask, Order and Celebrate
              </Text>
            </View>
          </View>

          <Text style={styles.location} numberOfLines={1}>
            📍 Your Location
          </Text>

          <TouchableOpacity
            style={styles.searchContainer}
            activeOpacity={0.9}
            onPress={() => router.push("/search")}
          >
            <Text style={styles.searchIcon}>🔍</Text>
            <Text style={styles.searchPlaceholder}>Search food, drinks, desserts...</Text>
          </TouchableOpacity>
        </View>

        <TouchableOpacity
          style={styles.orderStatusCard}
          activeOpacity={0.9}
          onPress={() => router.push("/order-status")}
        >
          <View style={styles.orderStatusIcon}>
            <Text style={styles.orderStatusIconText}>📦</Text>
          </View>

          <View style={styles.orderStatusContent}>
            <Text style={styles.orderStatusEyebrow}>
              {latestOrder ? "Order status" : "Order status"}
            </Text>
            <Text style={styles.orderStatusTitle}>
              {latestOrder
                ? deliveryStatusLabels[latestOrder.status]
                : "No active order yet"}
            </Text>
            <Text style={styles.orderStatusTotal}>
              {latestOrder
                ? `Total ₹${latestOrder.total}`
                : "Your delivery updates will appear here"}
            </Text>
          </View>

          {latestOrder && <Text style={styles.orderStatusArrow}>›</Text>}
        </TouchableOpacity>

        <View style={styles.section}>
          <View style={styles.sectionHeader}>
            <Text style={styles.sectionTitle}>Popular Near You</Text>
            <TouchableOpacity>
              <Text style={styles.seeAll}>See All</Text>
            </TouchableOpacity>
          </View>

          {products.length === 0 ? (
            <View style={styles.emptyState}>
              <Text style={styles.emptyStateText}>No products available</Text>
            </View>
          ) : (
            products.map((product) => (
              <FoodCard
                key={product.id}
                id={product.id}
                name={product.name}
                description={
                  typeof product.description === "string" ? product.description : "Fresh and tasty"
                }
                price={String(product.price)}
                image={String(product.image ?? "🍽️")}
                rating={String(product.rating ?? "4.5")}
              />
            ))
          )}
        </View>

        <View style={styles.section}>
          <View style={styles.sectionHeader}>
            <Text style={styles.sectionTitle}>Categories</Text>
            <TouchableOpacity>
              <Text style={styles.seeAll}>See All</Text>
            </TouchableOpacity>
          </View>

          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={styles.categoryScrollContent}
          >
            {categories.map((category) => {
              const categoryLabel =
                typeof category.icon === "string" && category.icon.trim() && category.icon.length <= 3
                  ? category.icon
                  : category.name?.slice(0, 1).toUpperCase() || "#";

              return (
                <TouchableOpacity key={category.id} style={styles.categoryCard} activeOpacity={0.9}>
                  <View style={styles.categoryIconContainer}>
                    <Text style={styles.categoryIcon}>{categoryLabel}</Text>
                  </View>
                  <Text style={styles.categoryName} numberOfLines={1} ellipsizeMode="tail">
                    {category.name}
                  </Text>
                </TouchableOpacity>
              );
            })}
          </ScrollView>
        </View>

        {cartCount > 0 && (
          <View style={styles.cartInfo}>
            <Text style={styles.cartInfoText}>🛒 {cartCount} item{cartCount > 1 ? "s" : ""} added to cart</Text>
          </View>
        )}

        <View style={{ height: 24 }} />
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
    paddingBottom: 30,
  },

  header: {
    backgroundColor: ThemeTokens.surface,
    paddingHorizontal: 20,
    paddingTop: 20,
    paddingBottom: 24,
    borderBottomWidth: 3,
    borderBottomColor: ThemeTokens.primary,
  },

  headerTop: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },

  contactInfo: {
    flex: 1,
    minWidth: 0,
    gap: 4,
  },

  contactText: {
    color: ThemeTokens.secondary,
    fontSize: 10,
    fontWeight: "600",
  },

  brandInfo: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    marginTop: 16,
  },

  logoContainer: {
    width: 112,
    height: 78,
    borderRadius: Radius.xs,
    backgroundColor: ThemeTokens.surface,
    overflow: "hidden",
    borderWidth: 1,
    borderColor: ThemeTokens.border,
  },

  logo: {
    width: "100%",
    height: "100%",
  },

  brandText: {
    flex: 1,
    minWidth: 0,
  },

  brandName: {
    color: ThemeTokens.secondary,
    fontFamily: Fonts.serif,
    fontSize: 24,
    fontWeight: "700",
  },

  location: {
    color: ThemeTokens.secondary,
    fontSize: 13,
    fontWeight: "700",
    marginTop: 12,
  },

  brandTagline: {
    color: ThemeTokens.primary,
    fontSize: 11,
    fontStyle: "italic",
    fontWeight: "700",
    marginTop: 5,
  },

  notificationButton: {
    width: 42,
    height: 42,
    backgroundColor: ThemeTokens.primarySoft,
    borderRadius: Radius.xs,
    justifyContent: "center",
    alignItems: "center",
    position: "relative",
  },

  notificationIcon: {
    fontSize: 19,
  },

  notificationDot: {
    width: 9,
    height: 9,
    backgroundColor: ThemeTokens.surface,
    borderRadius: 999,
    position: "absolute",
    top: 8,
    right: 8,
  },

  searchContainer: {
    height: 52,
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.sm,
    marginTop: 18,
    flexDirection: "row",
    alignItems: "center",
    paddingHorizontal: 14,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
  },

  searchIcon: {
    fontSize: 18,
    marginRight: 10,
  },

  searchPlaceholder: {
    flex: 1,
    fontSize: 14,
    color: ThemeTokens.textMuted,
  },

  orderStatusCard: {
    backgroundColor: ThemeTokens.surface,
    marginHorizontal: 20,
    marginTop: 18,
    padding: 14,
    borderRadius: Radius.sm,
    flexDirection: "row",
    alignItems: "center",
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    borderLeftWidth: 4,
    borderLeftColor: ThemeTokens.accent,
  },

  orderStatusIcon: {
    width: 46,
    height: 46,
    borderRadius: Radius.xs,
    backgroundColor: ThemeTokens.primarySoft,
    justifyContent: "center",
    alignItems: "center",
  },

  orderStatusIconText: {
    fontSize: 22,
  },

  orderStatusContent: {
    flex: 1,
    marginLeft: 12,
  },

  orderStatusEyebrow: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
    fontWeight: "700",
    textTransform: "uppercase",
    letterSpacing: 0.4,
  },

  orderStatusTitle: {
    color: ThemeTokens.text,
    fontSize: 16,
    fontWeight: "800",
    marginTop: 3,
  },

  orderStatusTotal: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    marginTop: 3,
  },

  orderStatusArrow: {
    color: ThemeTokens.primary,
    fontSize: 28,
    lineHeight: 30,
    marginLeft: 8,
  },

  promoCard: {
    backgroundColor: ThemeTokens.secondary,
    borderRadius: Radius.xl,
    marginHorizontal: 20,
    marginTop: 22,
    padding: 18,
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 12 },
    shadowOpacity: 0.15,
    shadowRadius: 18,
    elevation: 6,
  },

  promoTextWrap: {
    flex: 1,
    paddingRight: 10,
  },

  promoBadge: {
    color: ThemeTokens.accent,
    fontSize: 11,
    fontWeight: "800",
    letterSpacing: 0.8,
  },

  promoTitle: {
    color: ThemeTokens.onPrimary,
    fontSize: 28,
    fontWeight: "800",
    marginTop: 8,
    letterSpacing: -0.5,
  },

  promoText: {
    color: ThemeTokens.onPrimary,
    fontSize: 13,
    marginTop: 4,
  },

  promoButton: {
    backgroundColor: ThemeTokens.primary,
    alignSelf: "flex-start",
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: Radius.sm,
    marginTop: 14,
  },

  promoButtonText: {
    color: ThemeTokens.onPrimary,
    fontWeight: "700",
    fontSize: 12,
  },

  promoImageWrap: {
    width: 74,
    height: 74,
    borderRadius: Radius.md,
    backgroundColor: "rgba(255,255,255,0.08)",
    justifyContent: "center",
    alignItems: "center",
  },

  promoImage: {
    fontSize: 44,
  },

  section: {
    marginTop: 28,
    paddingHorizontal: 20,
  },

  sectionHeader: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    marginBottom: 14,
  },

  sectionTitle: {
    fontFamily: Fonts.serif,
    fontSize: 22,
    fontWeight: "700",
    color: ThemeTokens.text,
  },

  seeAll: {
    color: ThemeTokens.primary,
    fontSize: 13,
    fontWeight: "700",
  },

  categoryScrollContent: {
    paddingRight: 20,
  },

  categoryCard: {
    width: 84,
    marginRight: 12,
    alignItems: "center",
    paddingVertical: 8,
    borderRadius: Radius.xs,
    overflow: "hidden",
  },

  categoryIconContainer: {
    width: 54,
    height: 54,
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.xs,
    justifyContent: "center",
    alignItems: "center",
    borderWidth: 1,
    borderColor: ThemeTokens.border,
  },

  categoryIcon: {
    fontSize: 20,
    fontWeight: "800",
    color: ThemeTokens.primary,
  },

  categoryName: {
    marginTop: 8,
    fontSize: 11,
    fontWeight: "700",
    color: ThemeTokens.text,
    textAlign: "center",
    width: "100%",
  },

  emptyState: {
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.sm,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    paddingVertical: 24,
    alignItems: "center",
    justifyContent: "center",
  },

  emptyStateText: {
    color: ThemeTokens.textMuted,
    fontSize: 14,
    fontWeight: "600",
  },

  cartInfo: {
    backgroundColor: ThemeTokens.primarySoft,
    marginHorizontal: 20,
    marginTop: 18,
    padding: 12,
    borderRadius: Radius.sm,
    alignItems: "center",
  },

  cartInfoText: {
    color: ThemeTokens.primary,
    fontWeight: "700",
    fontSize: 13,
  },
});
