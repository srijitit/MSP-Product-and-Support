import { router } from "expo-router";
import { useContext, useState } from "react";
import { Image, StyleSheet, Text, TouchableOpacity, View } from "react-native";
import { useAuth } from "../context/AuthContext";
import { CartContext } from "../context/CartContext";
import { Radius, Shadows, ThemeTokens } from "../constants/theme";

type FoodCardProps = {
  id: number;
  name: string;
  description: string;
  price: string;
  image: string;
  rating: string;
};

export default function FoodCard({
  id,
  name,
  description,
  price,
  image,
  rating,
}: FoodCardProps) {
  const cart = useContext(CartContext);
  const { customer } = useAuth();
  const [added, setAdded] = useState(false);

  const handleAddToCart = () => {
    if (!customer) {
      router.push("/(tabs)/profile");
      return;
    }

    if (!cart) return;

    cart.addToCart({
      id,
      name,
      price: Number(price),
      image,
    });

    setAdded(true);
    setTimeout(() => setAdded(false), 2000);
  };

  const looksLikeImageUrl = (value: string) => {
    if (!value) return false;
    return value.startsWith("http://") || value.startsWith("https://") || value.startsWith("/") || value.startsWith("storage/");
  };

  const renderProductImage = () => {
    if (!image || !looksLikeImageUrl(image)) {
      return <Text style={styles.image}>{image || "🍽️"}</Text>;
    }

    return (
      <Image
        source={{ uri: image }}
        style={styles.foodImage}
        resizeMode="cover"
      />
    );
  };

  return (
    <View style={styles.card}>
      {added && (
        <View style={styles.notification}>
          <Text style={styles.notificationText}>✓ Added to Cart</Text>
        </View>
      )}

      <TouchableOpacity style={styles.historyButton} onPress={() => router.push("/order-history")}>
        <Text style={styles.historyText}>🧾</Text>
      </TouchableOpacity>

      <View style={styles.imageContainer}>
        {renderProductImage()}
      </View>

      <View style={styles.details}>
        <Text style={styles.name}>{name}</Text>
        <Text style={styles.description} numberOfLines={2}>
          {description}
        </Text>

        <View style={styles.bottomRow}>
          <View>
            <Text style={styles.price}>₹{price}</Text>
            <Text style={styles.rating}>⭐ {rating}</Text>
          </View>

          <TouchableOpacity style={styles.addButton} onPress={handleAddToCart}>
            <Text style={styles.addButtonText}>+</Text>
          </TouchableOpacity>
        </View>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.sm,
    marginBottom: 16,
    padding: 12,
    flexDirection: "row",
    alignItems: "center",
    position: "relative",
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    borderLeftWidth: 4,
    borderLeftColor: ThemeTokens.primary,
    ...Shadows.sm,
  },

  notification: {
    position: "absolute",
    top: -8,
    left: 18,
    right: 18,
    backgroundColor: ThemeTokens.success,
    paddingVertical: 7,
    paddingHorizontal: 12,
    borderRadius: 10,
    zIndex: 20,
    alignItems: "center",
  },

  notificationText: {
    color: ThemeTokens.onPrimary,
    fontWeight: "700",
    fontSize: 12,
  },

  historyButton: {
    position: "absolute",
    right: 14,
    top: 10,
    zIndex: 10,
    width: 32,
    height: 32,
    borderRadius: Radius.xs,
    backgroundColor: ThemeTokens.primarySoft,
    alignItems: "center",
    justifyContent: "center",
  },

  historyText: {
    fontSize: 16,
    color: ThemeTokens.primary,
  },

  imageContainer: {
    width: 90,
    height: 90,
    backgroundColor: ThemeTokens.primarySoft,
    borderRadius: Radius.xs,
    justifyContent: "center",
    alignItems: "center",
    overflow: "hidden",
  },

  foodImage: {
    width: "100%",
    height: "100%",
    borderRadius: Radius.xs,
  },

  image: {
    fontSize: 46,
  },

  details: {
    flex: 1,
    paddingLeft: 14,
    justifyContent: "space-between",
  },

  name: {
    fontSize: 17,
    fontWeight: "800",
    color: ThemeTokens.text,
    paddingRight: 26,
  },

  description: {
    fontSize: 12.5,
    color: ThemeTokens.textMuted,
    marginTop: 5,
    lineHeight: 17,
  },

  bottomRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "flex-end",
    marginTop: 10,
  },

  price: {
    fontSize: 16,
    fontWeight: "800",
    color: ThemeTokens.primary,
  },

  rating: {
    fontSize: 12,
    color: ThemeTokens.textMuted,
    marginTop: 4,
    fontWeight: "600",
  },

  addButton: {
    width: 38,
    height: 38,
    backgroundColor: ThemeTokens.primary,
    borderRadius: Radius.xs,
    justifyContent: "center",
    alignItems: "center",
  },

  addButtonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 26,
    fontWeight: "700",
    lineHeight: 28,
  },
});