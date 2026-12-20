import { router } from "expo-router";
import { useContext } from "react";
import FoodCard from "../components/FoodCard";
import { CartContext } from "../context/CartContext";

import {
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from "react-native";

const categories = [
  { id: 1, name: "Burger", icon: "🍔" },
  { id: 2, name: "Pizza", icon: "🍕" },
  { id: 3, name: "Chicken", icon: "🍗" },
  { id: 4, name: "Drinks", icon: "🥤" },
  { id: 5, name: "Dessert", icon: "🍰" },
];

export default function HomeScreen() {
  const cart = useContext(CartContext);

  // Calculate total quantity of all cart items
  const cartCount =
    cart?.cartItems.reduce(
      (total, item) => total + item.quantity,
      0
    ) || 0;

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView showsVerticalScrollIndicator={false}>

        {/* Header */}
        <View style={styles.header}>
          <View style={styles.headerTop}>
            <View>
              <Text style={styles.greeting}>Hello 👋</Text>
              <Text style={styles.logo}>FoodApp</Text>
            </View>

            {/* Cart Button */}
            <TouchableOpacity
              style={styles.cartButton}
              onPress={() => router.push("/cart")}
            >
              <Text style={styles.cartButtonText}>
                🛒 Cart
              </Text>

              {/* Cart Badge */}
              {cartCount > 0 && (
                <View style={styles.cartBadge}>
                  <Text style={styles.cartBadgeText}>
                    {cartCount}
                  </Text>
                </View>
              )}
            </TouchableOpacity>
          </View>

          {/* Search */}
          <TextInput
            style={styles.searchBox}
            placeholder="Search for food..."
            placeholderTextColor="#999"
          />
        </View>

        {/* Categories */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>
            Categories
          </Text>

          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
          >
            {categories.map((category) => (
              <View
                key={category.id}
                style={styles.categoryCard}
              >
                <Text style={styles.categoryIcon}>
                  {category.icon}
                </Text>

                <Text style={styles.categoryName}>
                  {category.name}
                </Text>
              </View>
            ))}
          </ScrollView>
        </View>

        {/* Popular Foods */}
        <View style={styles.section}>
          <Text style={styles.sectionTitle}>
            Popular Foods 🔥
          </Text>

          <FoodCard
            id={1}
            name="Classic Burger"
            description="Delicious beef burger with cheese"
            price="199"
            image="https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=800&q=80"
            rating="4.8"
          />

          <FoodCard
            id={2}
            name="Cheese Pizza"
            description="Fresh cheese with tasty toppings"
            price="299"
            image="https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=800&q=80"
            rating="4.7"
          />

          <FoodCard
            id={3}
            name="Chicken Bucket"
            description="Crispy and juicy fried chicken"
            price="349"
            image="https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=800&q=80"
            rating="4.9"
          />
        </View>

        <View style={{ height: 30 }} />

      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: "#F8F8F8",
  },

  header: {
    backgroundColor: "#FF6B35",
    padding: 20,
    paddingTop: 20,
    borderBottomLeftRadius: 25,
    borderBottomRightRadius: 25,
  },

  headerTop: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },

  greeting: {
    color: "#FFF",
    fontSize: 16,
  },

  logo: {
    color: "#FFF",
    fontSize: 28,
    fontWeight: "bold",
    marginTop: 4,
  },

  cartButton: {
    backgroundColor: "#FFFFFF",
    paddingHorizontal: 14,
    paddingVertical: 10,
    borderRadius: 12,
    position: "relative",
  },

  cartButtonText: {
    color: "#FF6B35",
    fontWeight: "bold",
    fontSize: 14,
  },

  cartBadge: {
    position: "absolute",
    top: -8,
    right: -8,
    backgroundColor: "#EF4444",
    width: 22,
    height: 22,
    borderRadius: 11,
    justifyContent: "center",
    alignItems: "center",
    borderWidth: 2,
    borderColor: "#FF6B35",
  },

  cartBadgeText: {
    color: "#FFFFFF",
    fontSize: 11,
    fontWeight: "bold",
  },

  searchBox: {
    backgroundColor: "#FFF",
    borderRadius: 12,
    paddingHorizontal: 15,
    height: 48,
    marginTop: 20,
    fontSize: 16,
  },

  section: {
    marginTop: 25,
    paddingHorizontal: 20,
  },

  sectionTitle: {
    fontSize: 21,
    fontWeight: "bold",
    marginBottom: 15,
    color: "#222",
  },

  categoryCard: {
    backgroundColor: "#FFF",
    width: 85,
    height: 95,
    borderRadius: 15,
    marginRight: 12,
    justifyContent: "center",
    alignItems: "center",
    elevation: 2,
  },

  categoryIcon: {
    fontSize: 32,
  },

  categoryName: {
    marginTop: 7,
    fontSize: 13,
    fontWeight: "600",
  },
});