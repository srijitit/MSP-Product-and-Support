import { Ionicons } from "@expo/vector-icons";
import { router } from "expo-router";
import { useEffect, useRef, useState } from "react";
import { Image, StyleSheet, Text, TouchableOpacity, View } from "react-native";
import { Radius, Shadows, ThemeTokens } from "../constants/theme";
import { useAuth } from "../context/AuthContext";
import type { MenuAddOn, MenuVariant } from "../services/api";
import ItemCustomizationModal from "./ItemCustomizationModal";

type FoodCardProps = {
  id: number;
  name: string;
  description: string;
  price: string;
  image: string;
  rating: string;
  variants?: MenuVariant[];
  addOns?: MenuAddOn[];
};

export default function FoodCard({
  id,
  name,
  description,
  price,
  image,
  rating,
  variants,
  addOns,
}: FoodCardProps) {
  const { customer } = useAuth();
  const [added, setAdded] = useState(false);
  const [customizationVisible, setCustomizationVisible] = useState(false);
  const resetTimer = useRef<ReturnType<typeof setTimeout> | null>(null);

  useEffect(() => {
    return () => {
      if (resetTimer.current) clearTimeout(resetTimer.current);
    };
  }, []);

  const handleOpenCustomization = () => {
    if (!customer) {
      router.push("/(tabs)/profile");
      return;
    }

    setCustomizationVisible(true);
  };

  const handleAdded = () => {
    setAdded(true);
    if (resetTimer.current) clearTimeout(resetTimer.current);
    resetTimer.current = setTimeout(() => setAdded(false), 2000);
  };

  const looksLikeImageUrl = (value: string) =>
    value.startsWith("http://") ||
    value.startsWith("https://") ||
    value.startsWith("/") ||
    value.startsWith("storage/") ||
    value.startsWith("images/");

  const renderProductImage = () => {
    if (!image || !looksLikeImageUrl(image)) {
      return <Text style={styles.imageFallback}>{image || "🍽️"}</Text>;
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
    <>
      <View style={styles.card}>
      {added && (
        <View style={styles.notification}>
          <Ionicons name="checkmark-circle" size={16} color={ThemeTokens.onPrimary} />
          <Text style={styles.notificationText}>Added to Cart</Text>
        </View>
      )}

      <View style={styles.imageContainer}>{renderProductImage()}</View>

      <View style={styles.details}>
        <Text style={styles.name} numberOfLines={2}>
          {name}
        </Text>
        <Text style={styles.description} numberOfLines={2}>
          {description}
        </Text>

        <View style={styles.ratingRow}>
          <Ionicons name="star" size={14} color={ThemeTokens.accent} />
          <Text style={styles.rating}>
            {rating} (120+ reviews)
          </Text>
          <Text style={styles.metaDot}>•</Text>
          <Text style={styles.deliveryTime}>25 mins</Text>
        </View>

        <View style={styles.bottomRow}>
          <Text style={styles.price}>₹{price}</Text>
          <TouchableOpacity
            accessibilityRole="button"
            accessibilityLabel={`Add ${name} to cart`}
            style={styles.addButton}
            activeOpacity={0.85}
            onPress={handleOpenCustomization}
          >
            <Ionicons name="add" size={18} color={ThemeTokens.onPrimary} />
            <Text style={styles.addButtonText}>Customize</Text>
          </TouchableOpacity>
        </View>
      </View>
      </View>

      <ItemCustomizationModal
        visible={customizationVisible}
        id={id}
        name={name}
        price={Number(price)}
        image={image}
        variants={variants}
        addOns={addOns}
        onClose={() => setCustomizationVisible(false)}
        onAdded={handleAdded}
      />
    </>
  );
}

const styles = StyleSheet.create({
  card: {
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.lg,
    marginBottom: 14,
    padding: 12,
    flexDirection: "row",
    alignItems: "stretch",
    position: "relative",
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    ...Shadows.sm,
  },
  notification: {
    position: "absolute",
    top: -10,
    left: 18,
    right: 18,
    backgroundColor: ThemeTokens.success,
    paddingVertical: 7,
    paddingHorizontal: 12,
    borderRadius: Radius.pill,
    zIndex: 20,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
  },
  notificationText: {
    color: ThemeTokens.onPrimary,
    fontWeight: "700",
    fontSize: 12,
  },
  imageContainer: {
    width: 118,
    height: 118,
    backgroundColor: ThemeTokens.primarySoft,
    borderRadius: Radius.md,
    justifyContent: "center",
    alignItems: "center",
    overflow: "hidden",
  },
  foodImage: {
    width: "100%",
    height: "100%",
  },
  imageFallback: {
    fontSize: 44,
  },
  details: {
    flex: 1,
    minWidth: 0,
    paddingLeft: 12,
  },
  name: {
    color: ThemeTokens.text,
    fontSize: 16,
    fontWeight: "800",
  },
  description: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    lineHeight: 17,
    marginTop: 5,
  },
  ratingRow: {
    flexDirection: "row",
    alignItems: "center",
    marginTop: 8,
    flexWrap: "wrap",
  },
  rating: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
    fontWeight: "600",
    marginLeft: 4,
  },
  metaDot: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
    marginHorizontal: 4,
  },
  deliveryTime: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
  },
  bottomRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    marginTop: "auto",
    paddingTop: 8,
  },
  price: {
    color: ThemeTokens.primary,
    fontSize: 17,
    fontWeight: "800",
  },
  addButton: {
    height: 36,
    minWidth: 76,
    paddingHorizontal: 12,
    borderRadius: Radius.sm,
    backgroundColor: ThemeTokens.primary,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 3,
  },
  addButtonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 13,
    fontWeight: "800",
  },
});
