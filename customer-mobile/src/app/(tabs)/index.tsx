import { Ionicons } from "@expo/vector-icons";
import { Image } from "expo-image";
import { router } from "expo-router";
import { useContext, useEffect, useMemo, useRef, useState } from "react";
import {
  NativeScrollEvent,
  NativeSyntheticEvent,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from "react-native";
import FoodCard from "../../components/FoodCard";
import DietaryFilterBar from "../../components/DietaryFilterBar";
import { BrandBanner } from "../../components/BrandBanner";
import SupportPhoneLink from "../../components/SupportPhoneLink";
import SupportEmailLink from "../../components/SupportEmailLink";
import ShareMenuButton from "../../components/ShareMenuButton";
import { brandConfig } from "../../constants/brand";
import { MenuSkeleton } from "../../components/SkeletonLoader";
import { MaxContentWidth, Radius, ThemeTokens } from "../../constants/theme";
import { CartContext } from "../../context/CartContext";
import { deliveryStatusLabels, useOrders } from "../../context/OrderContext";
import { useBrand } from "../../context/BrandContext";
import {
  fetchCategories,
  fetchProducts,
  type CategoryItem,
  type MenuProduct,
} from "../../services/api";
import { filterMenuByDiet, type DietaryFilter } from "../../services/menu-filter";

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
  const { brand } = useBrand();
  const cart = useContext(CartContext);
  const { latestOrder } = useOrders();
  const [categories, setCategories] = useState<CategoryItem[]>([]);
  const [products, setProducts] = useState<MenuProduct[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [reloadToken, setReloadToken] = useState(0);
  const [dietaryFilter, setDietaryFilter] = useState<DietaryFilter>("all");
  const [activeCategoryName, setActiveCategoryName] = useState<string | null>(null);
  const scrollViewRef = useRef<ScrollView>(null);
  const categoryHeaderHeight = useRef(0);
  const sectionPositions = useRef(new Map<string, number>());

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
        setError(null);
      } catch (loadError) {
        if (!isMounted) return;
        setCategories([]);
        setProducts([]);
        setError(
          loadError instanceof Error
            ? loadError.message
            : "Unable to load the menu."
        );
      } finally {
        if (isMounted) setLoading(false);
      }
    };

    void loadData();

    return () => {
      isMounted = false;
    };
  }, [reloadToken]);

  const handleRetry = () => {
    setLoading(true);
    setError(null);
    setReloadToken((current) => current + 1);
  };

  const cartCount =
    cart?.cartItems.reduce((total, item) => total + item.quantity, 0) ?? 0;
  const cartSubtotal =
    cart?.cartItems.reduce(
      (total, item) => total + item.price * item.quantity,
      0
    ) ?? 0;
  const filteredProducts = useMemo(
    () => filterMenuByDiet(products, dietaryFilter),
    [dietaryFilter, products]
  );
  const derivedCategories = useMemo(() => {
    const categoryMap = new Map<string, CategoryItem>();

    filteredProducts.forEach((product) => {
      const name = product.category_name?.trim();
      if (!name || categoryMap.has(name.toLowerCase())) return;

      categoryMap.set(name.toLowerCase(), {
        id: product.category_id ?? 0,
        name,
      });
    });

    return Array.from(categoryMap.values());
  }, [filteredProducts]);

  const visibleCategories = useMemo(
    () =>
      categories.length > 0
        ? categories
        : derivedCategories.length > 0
          ? derivedCategories
          : fallbackCategories,
    [categories, derivedCategories]
  );

  const categorySections = useMemo(
    () =>
      visibleCategories
        .map((category) => ({
          category,
          products: filteredProducts.filter((product) => {
            const matchesCategoryName =
              product.category_name?.trim().toLowerCase() ===
              category.name.trim().toLowerCase();
            const matchesCategoryId =
              category.id > 0 && product.category_id === category.id;

            return matchesCategoryName || matchesCategoryId;
          }),
        }))
        .filter((section) => section.products.length > 0),
    [filteredProducts, visibleCategories]
  );
  const activeCategory = categorySections.some(
    (section) => section.category.name === activeCategoryName
  )
    ? activeCategoryName
    : categorySections[0]?.category.name ?? null;

  const scrollToCategory = (categoryName: string) => {
    const sectionPosition = sectionPositions.current.get(categoryName);
    if (sectionPosition === undefined) return;

    setActiveCategoryName(categoryName);
    scrollViewRef.current?.scrollTo({
      y: Math.max(0, sectionPosition - categoryHeaderHeight.current - 8),
      animated: true,
    });
  };

  const handleScroll = (
    event: NativeSyntheticEvent<NativeScrollEvent>
  ) => {
    const scrollY = event.nativeEvent.contentOffset.y;
    const activePosition = scrollY + categoryHeaderHeight.current + 24;
    let nextActiveCategory = categorySections[0]?.category.name ?? null;

    categorySections.forEach((section) => {
      const sectionPosition = sectionPositions.current.get(
        section.category.name
      );

      if (
        sectionPosition !== undefined &&
        sectionPosition <= activePosition
      ) {
        nextActiveCategory = section.category.name;
      }
    });

    setActiveCategoryName((current) =>
      current === nextActiveCategory ? current : nextActiveCategory
    );
  };

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView
        ref={scrollViewRef}
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
        stickyHeaderIndices={[2]}
        onScroll={handleScroll}
        scrollEventThrottle={16}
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
                <SupportPhoneLink label="Support" compact />
              </View>
            </View>

            <View style={styles.brandRow}>
              <BrandBanner
                style={styles.bannerImage}
                contentFit="cover"
                accessibilityLabel="MSP Products and Publishing header banner"
              />
              <View style={styles.logoContainer}>
                <Image
                  source={brandConfig.assets.logo}
                  style={styles.logo}
                  contentFit="cover"
                  accessibilityLabel="MSP Products and Publishing logo"
                />
              </View>
              <View style={styles.brandText}>
                <Text style={styles.brandName}>{brand.name}</Text>
                <Text style={styles.brandTagline}>
                  {brand.tagline}
                </Text>
              </View>
            </View>

            {brand.announcement ? (
              <View style={styles.announcement} role="status">
                <Text style={styles.announcementText}>{brand.announcement}</Text>
              </View>
            ) : null}

            <View style={styles.contactRow}>
              <Text style={styles.contactText} numberOfLines={1}>
                mspproductsandpublishing2025@gmail.com
              </Text>
              <SupportPhoneLink label="Call support" />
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

        <View
          style={styles.categorySection}
          onLayout={(event) => {
            categoryHeaderHeight.current = event.nativeEvent.layout.height;
          }}
        >
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={styles.categoryScrollContent}
          >
            {categorySections.map(({ category }) => (
              <TouchableOpacity
                key={category.id || category.name}
                accessibilityRole="button"
                accessibilityLabel={`Browse ${category.name}`}
                accessibilityState={{
                  selected: activeCategory === category.name,
                }}
                style={[
                  styles.categoryChip,
                  activeCategory === category.name &&
                    styles.categoryChipActive,
                ]}
                activeOpacity={0.85}
                onPress={() => scrollToCategory(category.name)}
              >
                <Text style={styles.categoryIcon}>{getCategoryIcon(category)}</Text>
                <Text
                  style={[
                    styles.categoryName,
                    activeCategory === category.name &&
                      styles.categoryNameActive,
                  ]}
                  numberOfLines={1}
                >
                  {category.name}
                </Text>
              </TouchableOpacity>
            ))}
          </ScrollView>
          <DietaryFilterBar
            value={dietaryFilter}
            onChange={(filter) => {
              setDietaryFilter(filter);
              setActiveCategoryName(null);
            }}
          />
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

          {loading ? (
            <MenuSkeleton />
          ) : error ? (
            <View style={styles.errorState}>
              <Ionicons
                name="alert-circle-outline"
                size={34}
                color={ThemeTokens.primary}
              />
              <Text style={styles.errorStateText}>{error}</Text>
              <TouchableOpacity
                accessibilityRole="button"
                style={styles.retryButton}
                onPress={handleRetry}
              >
                <Text style={styles.retryButtonText}>Try again</Text>
              </TouchableOpacity>
            </View>
          ) : filteredProducts.length === 0 ? (
            <View style={styles.emptyState}>
              <Ionicons name="restaurant-outline" size={34} color={ThemeTokens.primary} />
              <Text style={styles.emptyStateText}>No products available right now</Text>
            </View>
          ) : (
            filteredProducts.map((product) => (
              <FoodCard
                key={product.id}
                id={product.id}
                name={product.name_en ?? product.name}
                nameBn={product.name_bengali}
                description={product.description || "Fresh and tasty"}
                descriptionBn={product.description_bengali}
                price={String(product.price)}
                image={String(product.image ?? "")}
                isAvailable={product.is_available}
                rating={String(product.rating ?? "4.5")}
                variants={product.variants}
                addOns={product.addOns}
                dietaryType={product.dietary_type}
                gstApplicable={product.gst_applicable}
                customizations={product.customizations}
                servingSize={product.serving_size}
                servingCapacity={product.serving_capacity}
              />
            ))
          )}
        </View>

        {categorySections.map(({ category, products: categoryProducts }) => (
          <View
            key={category.id || category.name}
            style={styles.menuCategorySection}
            onLayout={(event) => {
              sectionPositions.current.set(
                category.name,
                event.nativeEvent.layout.y
              );
            }}
          >
            <View style={styles.menuCategoryHeader}>
              <Text style={styles.menuCategoryTitle}>{category.name}</Text>
              <Text style={styles.menuCategoryCount}>
                {categoryProducts.length} item
                {categoryProducts.length === 1 ? "" : "s"}
              </Text>
            </View>

            {categoryProducts.map((product) => (
              <FoodCard
                key={product.id}
                id={product.id}
                name={product.name_en ?? product.name}
                nameBn={product.name_bengali}
                description={product.description || "Fresh and tasty"}
                descriptionBn={product.description_bengali}
                price={String(product.price)}
                image={String(product.image ?? "")}
                isAvailable={product.is_available}
                rating={String(product.rating ?? "4.5")}
                variants={product.variants}
                addOns={product.addOns}
                dietaryType={product.dietary_type}
                gstApplicable={product.gst_applicable}
                customizations={product.customizations}
                servingSize={product.serving_size}
                servingCapacity={product.serving_capacity}
              />
            ))}
          </View>
        ))}

        <View style={styles.footer}>
          <Image
            source={brandConfig.assets.logo}
            style={styles.footerLogo}
            contentFit="contain"
            accessibilityLabel="MSP Products and Publishing logo"
          />
          <Text style={styles.footerBrand}>{brand.name}</Text>
          <Text style={styles.footerTagline}>{brand.tagline}</Text>
          <ShareMenuButton />
          <SupportPhoneLink label="Call support" style={styles.footerSupport} />
          <SupportEmailLink label="Email support" style={styles.footerSupport} />
          <Text style={styles.footerCopyright}>
            © {new Date().getFullYear()} {brand.name}
          </Text>
        </View>

        <View style={styles.bottomSpacer} />
      </ScrollView>

      {cartCount > 0 && (
        <TouchableOpacity
          accessibilityRole="button"
          accessibilityLabel={`View cart with ${cartCount} items and subtotal ₹${cartSubtotal}`}
          style={styles.cartInfo}
          onPress={() => router.push("/(tabs)/cart")}
        >
          <View style={styles.cartInfoSummary}>
            <Text style={styles.cartInfoText}>
              {cartCount} item{cartCount > 1 ? "s" : ""}
            </Text>
            <Text style={styles.cartInfoSubtotal}>Subtotal ₹{cartSubtotal}</Text>
          </View>
          <View style={styles.cartInfoAction}>
            <Text style={styles.cartInfoActionText}>View cart</Text>
            <Ionicons
              name="arrow-forward"
              size={16}
              color={ThemeTokens.onPrimary}
            />
          </View>
        </TouchableOpacity>
      )}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: ThemeTokens.background,
  },
  scrollContent: {
    paddingBottom: 96,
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
  brandRow: {
    position: "relative",
    flexDirection: "row",
    alignItems: "center",
    marginTop: 16,
    gap: 12,
    minHeight: 82,
    padding: 12,
    borderRadius: Radius.lg,
    overflow: "hidden",
    backgroundColor: ThemeTokens.surface,
  },
  bannerImage: {
    position: "absolute",
    top: 0,
    left: 0,
    right: 0,
    bottom: 0,
    opacity: 0.14,
  },
  logoContainer: {
    width: 58,
    height: 58,
    borderRadius: Radius.md,
    overflow: "hidden",
    backgroundColor: ThemeTokens.surface,
    zIndex: 1,
  },
  logo: {
    width: "100%",
    height: "100%",
  },
  brandText: {
    flex: 1,
    zIndex: 1,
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
  announcement: {
    marginHorizontal: 16,
    marginTop: 12,
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: Radius.md,
    backgroundColor: ThemeTokens.primarySoft,
  },
  announcementText: {
    color: ThemeTokens.text,
    fontSize: 13,
    fontWeight: "700",
    textAlign: "center",
  },
  contactRow: {
    flexDirection: "row",
    alignItems: "center",
    flexWrap: "wrap",
    gap: 10,
    marginTop: 12,
  },
  contactText: {
    flexShrink: 1,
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
    paddingVertical: 10,
    backgroundColor: ThemeTokens.background,
    zIndex: 10,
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
  categoryChipActive: {
    borderColor: ThemeTokens.primary,
    backgroundColor: ThemeTokens.primarySoft,
  },
  categoryIcon: {
    fontSize: 16,
  },
  categoryName: {
    color: ThemeTokens.text,
    fontSize: 12,
    fontWeight: "700",
  },
  categoryNameActive: {
    color: ThemeTokens.primary,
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
  errorState: {
    minHeight: 150,
    borderRadius: Radius.md,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 20,
    gap: 8,
  },
  errorStateText: {
    color: ThemeTokens.text,
    fontSize: 13,
    textAlign: "center",
  },
  retryButton: {
    minHeight: 36,
    paddingHorizontal: 14,
    borderRadius: Radius.sm,
    backgroundColor: ThemeTokens.primary,
    alignItems: "center",
    justifyContent: "center",
  },
  retryButtonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 12,
    fontWeight: "800",
  },
  menuCategorySection: {
    width: "100%",
    maxWidth: MaxContentWidth,
    alignSelf: "center",
    marginTop: 26,
    paddingHorizontal: 16,
  },
  menuCategoryHeader: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 12,
  },
  menuCategoryTitle: {
    color: ThemeTokens.primary,
    fontSize: 21,
    fontWeight: "800",
  },
  menuCategoryCount: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    fontWeight: "600",
  },
  cartInfo: {
    position: "absolute",
    left: 16,
    right: 16,
    bottom: 12,
    maxWidth: MaxContentWidth,
    alignSelf: "center",
    paddingVertical: 12,
    paddingHorizontal: 14,
    borderRadius: Radius.md,
    backgroundColor: ThemeTokens.primary,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    zIndex: 20,
  },
  cartInfoSummary: {
    flex: 1,
  },
  cartInfoText: {
    color: ThemeTokens.onPrimary,
    fontSize: 13,
    fontWeight: "700",
  },
  cartInfoSubtotal: {
    color: ThemeTokens.onPrimary,
    fontSize: 12,
    marginTop: 2,
  },
  cartInfoAction: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
  },
  cartInfoActionText: {
    color: ThemeTokens.onPrimary,
    fontSize: 13,
    fontWeight: "800",
  },
  bottomSpacer: {
    height: 24,
  },
  footer: {
    marginHorizontal: 20,
    marginTop: 28,
    paddingHorizontal: 20,
    paddingVertical: 24,
    borderRadius: Radius.lg,
    backgroundColor: ThemeTokens.surface,
    alignItems: "center",
    borderWidth: 1,
    borderColor: ThemeTokens.border,
  },
  footerLogo: {
    width: 160,
    height: 80,
  },
  footerBrand: {
    color: ThemeTokens.primary,
    fontSize: 15,
    fontWeight: "800",
    textAlign: "center",
    marginTop: 8,
  },
  footerTagline: {
    color: ThemeTokens.secondary,
    fontSize: 12,
    fontStyle: "italic",
    textAlign: "center",
    marginTop: 4,
  },
  footerSupport: {
    marginTop: 10,
    justifyContent: "center",
  },
  footerCopyright: {
    color: ThemeTokens.textMuted,
    fontSize: 10,
    textAlign: "center",
    marginTop: 12,
  },
});
