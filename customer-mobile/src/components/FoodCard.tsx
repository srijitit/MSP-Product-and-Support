import { Ionicons } from "@expo/vector-icons";
import { router } from "expo-router";
import { useEffect, useRef, useState } from "react";
import { Image, StyleSheet, Text, TouchableOpacity, View } from "react-native";
import { Radius, Shadows, ThemeTokens } from "../constants/theme";
import { useAuth } from "../context/AuthContext";
import type {
  MenuAddOn,
  MenuCustomization,
  MenuVariant,
} from "../services/api";
import ItemCustomizationModal from "./ItemCustomizationModal";

type FoodCardProps = {
  id: number;
  name: string;
  nameBn?: string;
  description: string;
  descriptionBn?: string;
  price: string;
  image: string;
  rating: string;
  variants?: MenuVariant[];
  addOns?: MenuAddOn[];
  dietaryType?: "veg" | "non_veg";
  gstApplicable?: boolean;
  customizations?: MenuCustomization[];
  servingSize?: "single_plate" | "family_pack" | "per_item";
  servingCapacity?: number;
};

export default function FoodCard({
  id,
  name,
  nameBn,
  description,
  descriptionBn,
  price,
  image,
  rating,
  variants,
  addOns,
  dietaryType = "veg",
  gstApplicable = false,
  customizations = [],
  servingSize = "per_item",
  servingCapacity,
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

  const servingLabel =
    servingSize === "family_pack"
      ? `Family pack${servingCapacity ? ` (${servingCapacity} persons)` : ""}`
      : servingSize === "single_plate"
        ? "Single plate"
        : "Per item";
  const customizationSummary = customizations
    .map((customization) => customization.label_en)
    .join(", ");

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
        <View style={styles.tagRow}>
          <View
            style={[
              styles.dietaryTag,
              dietaryType === "veg"
                ? styles.dietaryTagVeg
                : styles.dietaryTagNonVeg,
            ]}
          >
            <View
              style={[
                styles.dietaryDot,
                dietaryType === "veg"
                  ? styles.dietaryDotVeg
                  : styles.dietaryDotNonVeg,
              ]}
            />
            <Text style={styles.dietaryTagText}>
              {dietaryType === "veg" ? "VEG" : "NON-VEG"}
            </Text>
          </View>
          {gstApplicable ? (
            <Text style={styles.gstText}>GST applicable</Text>
          ) : null}
        </View>
        <Text style={styles.name} numberOfLines={2}>
          {name}
        </Text>
        {nameBn ? (
          <Text style={styles.nameBn} numberOfLines={2}>
            {nameBn}
          </Text>
        ) : null}
        <Text style={styles.description} numberOfLines={2}>
          {description}
        </Text>
        {descriptionBn ? (
          <Text style={styles.descriptionBn} numberOfLines={2}>
            {descriptionBn}
          </Text>
        ) : null}

        <View style={styles.metaRow}>
          <Text style={styles.servingText}>{servingLabel}</Text>
          {customizationSummary ? (
            <Text style={styles.customizationText} numberOfLines={1}>
              Options: {customizationSummary}
            </Text>
          ) : null}
        </View>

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
        customizations={customizations}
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
  tagRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    marginBottom: 5,
  },
  dietaryTag: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    paddingHorizontal: 7,
    paddingVertical: 4,
    borderRadius: Radius.pill,
  },
  dietaryTagVeg: {
    backgroundColor: "#ECFDF3",
  },
  dietaryTagNonVeg: {
    backgroundColor: "#FEF2F2",
  },
  dietaryDot: {
    width: 8,
    height: 8,
    borderRadius: 2,
    borderWidth: 1,
  },
  dietaryDotVeg: {
    borderColor: "#166534",
    backgroundColor: "#22C55E",
  },
  dietaryDotNonVeg: {
    borderColor: "#991B1B",
    backgroundColor: "#EF4444",
  },
  dietaryTagText: {
    color: ThemeTokens.text,
    fontSize: 10,
    fontWeight: "800",
  },
  gstText: {
    color: ThemeTokens.textMuted,
    fontSize: 10,
    fontWeight: "700",
  },
  name: {
    color: ThemeTokens.text,
    fontSize: 16,
    fontWeight: "800",
  },
  nameBn: {
    color: ThemeTokens.secondary,
    fontSize: 13,
    fontWeight: "700",
    marginTop: 2,
  },
  description: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    lineHeight: 17,
    marginTop: 5,
  },
  descriptionBn: {
    color: ThemeTokens.textMuted,
    fontSize: 11,
    lineHeight: 16,
    marginTop: 3,
  },
  metaRow: {
    flexDirection: "row",
    alignItems: "center",
    flexWrap: "wrap",
    gap: 8,
    marginTop: 6,
  },
  servingText: {
    color: ThemeTokens.textMuted,
    fontSize: 10,
    fontWeight: "700",
  },
  customizationText: {
    flexShrink: 1,
    color: ThemeTokens.textMuted,
    fontSize: 10,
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
