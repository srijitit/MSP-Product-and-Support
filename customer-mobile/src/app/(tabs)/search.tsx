import { useEffect, useMemo, useState } from "react";
import {
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
    TouchableOpacity,
    View,
} from "react-native";
import FoodCard from "../../components/FoodCard";
import DietaryFilterBar from "../../components/DietaryFilterBar";
import { MenuSkeleton } from "../../components/SkeletonLoader";
import { Radius, ThemeTokens } from "../../constants/theme";
import {
    fetchCategories,
    fetchProducts,
    type CategoryItem,
    type MenuProduct,
} from "../../services/api";
import { filterMenuByDiet, type DietaryFilter } from "../../services/menu-filter";

const SEARCH_DEBOUNCE_MS = 300;

const normalizeSearchText = (value: string) =>
  value.normalize("NFKC").toLocaleLowerCase().trim().replace(/\s+/g, " ");

export default function SearchScreen() {
  const [search, setSearch] = useState("");
  const [debouncedSearch, setDebouncedSearch] = useState("");
  const [selectedCategory, setSelectedCategory] = useState<string | null>(null);
  const [dietaryFilter, setDietaryFilter] = useState<DietaryFilter>("all");
  const [categories, setCategories] = useState<CategoryItem[]>([]);
  const [products, setProducts] = useState<MenuProduct[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [reloadToken, setReloadToken] = useState(0);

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
            : "Unable to load menu items."
        );
      } finally {
        if (isMounted) setLoading(false);
      }
    };

    loadData();

    return () => {
      isMounted = false;
    };
  }, [reloadToken]);

  const handleRetry = () => {
    setLoading(true);
    setError(null);
    setReloadToken((current) => current + 1);
  };

  useEffect(() => {
    const timer = setTimeout(() => {
      setDebouncedSearch(search);
    }, SEARCH_DEBOUNCE_MS);

    return () => clearTimeout(timer);
  }, [search]);

  const filteredProducts = useMemo(() => {
    const normalizedSearch = normalizeSearchText(debouncedSearch);
    const selectedCategoryId = categories.find(
      (category) =>
        category.name.toLocaleLowerCase() ===
        selectedCategory?.toLocaleLowerCase()
    )?.id;
    return filterMenuByDiet(products, dietaryFilter).filter((product) => {
      const searchableText = normalizeSearchText(
        [
          product.name,
          product.name_bengali,
          product.description,
          product.description_bengali,
        ]
          .filter((value): value is string => Boolean(value))
          .join(" ")
      );
      const matchesSearch =
        normalizedSearch.length === 0 ||
        searchableText.includes(normalizedSearch);
      const matchesCategory =
        !selectedCategory ||
        product.category_name?.toLocaleLowerCase() ===
          selectedCategory.toLocaleLowerCase() ||
        product.category_id === selectedCategoryId;

      return matchesSearch && matchesCategory;
    });
  }, [categories, debouncedSearch, dietaryFilter, products, selectedCategory]);

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView showsVerticalScrollIndicator={false}>

        {/* Header */}
        <View style={styles.header}>
          <Text style={styles.title}>Search</Text>
          <Text style={styles.subtitle}>
            Find your favorite food
          </Text>
        </View>

        <View style={styles.searchContainer}>
          <Text style={styles.searchIcon}>🔍</Text>

          <TextInput
            style={styles.searchInput}
            placeholder="Search food, restaurant..."
            placeholderTextColor="#999"
            value={search}
            onChangeText={setSearch}
          />
        </View>

        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Popular Categories</Text>

          <View style={styles.categories}>
            <TouchableOpacity
              style={[
                styles.categoryCard,
                !selectedCategory && styles.categoryCardActive,
              ]}
              onPress={() => setSelectedCategory(null)}
            >
              <Text style={styles.categoryIcon}>All</Text>
              <Text style={styles.categoryName}>All</Text>
            </TouchableOpacity>

            {categories.map((category) => {
              const isActive = selectedCategory === category.name;

              return (
                <TouchableOpacity
                  key={category.id || category.name}
                  style={[
                    styles.categoryCard,
                    isActive && styles.categoryCardActive,
                  ]}
                  onPress={() =>
                    setSelectedCategory((current) =>
                      current === category.name ? null : category.name
                    )
                  }
                >
                  <Text style={styles.categoryIcon}>
                    {typeof category.icon === "string" && category.icon.trim() && category.icon.length <= 3
                      ? category.icon
                      : category.name?.slice(0, 1).toUpperCase() || "#"}
                  </Text>

                  <Text style={styles.categoryName} numberOfLines={1} ellipsizeMode="tail">
                    {category.name}
                  </Text>
                </TouchableOpacity>
              );
            })}
          </View>
        </View>

        <View style={styles.section}>
          <Text style={styles.sectionTitle}>Menu Items</Text>
          <DietaryFilterBar value={dietaryFilter} onChange={setDietaryFilter} />

          {loading ? (
            <MenuSkeleton />
          ) : error ? (
            <View style={styles.errorState}>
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
              <Text style={styles.emptyStateText}>No menu items match your search</Text>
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

      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: ThemeTokens.background,
  },

  header: {
    paddingHorizontal: 20,
    paddingTop: 20,
  },

  title: {
    fontSize: 30,
    fontWeight: "bold",
    color: ThemeTokens.text,
  },

  subtitle: {
    fontSize: 15,
    color: ThemeTokens.textMuted,
    marginTop: 5,
  },

  searchContainer: {
    backgroundColor: ThemeTokens.surface,
    marginHorizontal: 20,
    marginTop: 25,
    height: 55,
    borderRadius: Radius.md,
    flexDirection: "row",
    alignItems: "center",
    paddingHorizontal: 15,
  },

  searchIcon: {
    fontSize: 20,
    marginRight: 10,
  },

  searchInput: {
    flex: 1,
    fontSize: 16,
    color: ThemeTokens.text,
  },

  section: {
    marginTop: 30,
    paddingHorizontal: 20,
  },

  sectionTitle: {
    fontSize: 20,
    fontWeight: "bold",
    color: ThemeTokens.text,
  },

  categories: {
    flexDirection: "row",
    flexWrap: "wrap",
    marginTop: 15,
    gap: 12,
  },

  categoryCard: {
    width: "30%",
    backgroundColor: ThemeTokens.surface,
    paddingVertical: 18,
    borderRadius: Radius.md,
    alignItems: "center",
    overflow: "hidden",
    borderWidth: 1,
    borderColor: "transparent",
  },

  categoryCardActive: {
    borderColor: ThemeTokens.primary,
    backgroundColor: ThemeTokens.primarySoft,
  },

  categoryIcon: {
    fontSize: 30,
    color: ThemeTokens.primary,
    fontWeight: "800",
  },

  categoryName: {
    marginTop: 8,
    fontSize: 12,
    fontWeight: "600",
    color: ThemeTokens.text,
    textAlign: "center",
    width: "100%",
  },

  productRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.md,
    padding: 14,
    marginTop: 12,
  },

  productInfo: {
    flex: 1,
    paddingRight: 12,
  },

  productName: {
    fontSize: 16,
    fontWeight: "700",
    color: ThemeTokens.text,
  },

  productDescription: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    marginTop: 4,
  },

  productPrice: {
    color: ThemeTokens.primary,
    fontSize: 15,
    fontWeight: "800",
    marginTop: 8,
  },

  productThumb: {
    width: 56,
    height: 56,
    borderRadius: Radius.sm,
    backgroundColor: ThemeTokens.primarySoft,
    justifyContent: "center",
    alignItems: "center",
    overflow: "hidden",
  },

  productImage: {
    width: "100%",
    height: "100%",
    borderRadius: Radius.sm,
  },

  productThumbText: {
    fontSize: 28,
  },

  emptyState: {
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.md,
    paddingVertical: 24,
    marginTop: 16,
    alignItems: "center",
    justifyContent: "center",
  },

  emptyStateText: {
    color: ThemeTokens.textMuted,
    fontSize: 14,
    fontWeight: "600",
  },
  errorState: {
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.md,
    paddingVertical: 24,
    paddingHorizontal: 20,
    marginTop: 16,
    alignItems: "center",
    justifyContent: "center",
    gap: 10,
  },
  errorStateText: {
    color: ThemeTokens.text,
    fontSize: 14,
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
});