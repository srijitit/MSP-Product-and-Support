import { useEffect, useState } from "react";
import {
    Image,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
    TouchableOpacity,
    View,
} from "react-native";
import { Radius, ThemeTokens } from "../../constants/theme";
import {
    fetchCategories,
    fetchProducts,
    type CategoryItem,
    type MenuProduct,
} from "../../services/api";

export default function SearchScreen() {
  const [search, setSearch] = useState("");
  const [selectedCategory, setSelectedCategory] = useState<string | null>(null);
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

  const filteredProducts = products.filter((product) => {
    const text = `${product.name} ${product.description ?? ""}`.toLowerCase();
    const matchesSearch = text.includes(search.toLowerCase());
    const matchesCategory =
      !selectedCategory ||
      product.category_name?.toLowerCase() === selectedCategory.toLowerCase() ||
      product.category_id === categories.find((category) => category.name.toLowerCase() === selectedCategory.toLowerCase())?.id;

    return matchesSearch && matchesCategory;
  });

  const renderProductThumb = (product: MenuProduct) => {
    const image = product.image || "";
    const hasValidImage =
      image.startsWith("http://") ||
      image.startsWith("https://") ||
      image.startsWith("/") ||
      image.startsWith("storage/") ||
      image.startsWith("images/");

    if (!hasValidImage) {
      return <Text style={styles.productThumbText}>{image || "🍽️"}</Text>;
    }

    return (
      <Image
        source={{ uri: image }}
        style={styles.productImage}
        resizeMode="cover"
      />
    );
  };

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

          {filteredProducts.length === 0 ? (
            <View style={styles.emptyState}>
              <Text style={styles.emptyStateText}>No menu items match your search</Text>
            </View>
          ) : (
            filteredProducts.map((product) => (
              <View key={product.id} style={styles.productRow}>
                <View style={styles.productInfo}>
                  <Text style={styles.productName}>{product.name}</Text>
                  <Text style={styles.productDescription} numberOfLines={2}>
                    {product.description || "Fresh and tasty"}
                  </Text>
                  <Text style={styles.productPrice}>₹{product.price}</Text>
                </View>

                <View style={styles.productThumb}>
                  {renderProductThumb(product)}
                </View>
              </View>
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
});