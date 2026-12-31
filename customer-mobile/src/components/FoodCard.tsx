import { Ionicons } from "@expo/vector-icons";
import { router } from "expo-router";
import { useEffect, useRef, useState } from "react";
import { Image } from "expo-image";
import { StyleSheet, Text, TouchableOpacity, View } from "react-native";
import { Radius, Shadows, ThemeTokens } from "../constants/theme";
import { useAuth } from "../context/AuthContext";
import type {
  MenuAddOn,
  MenuCustomization,
  MenuVariant,
  DietaryType,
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
  dietaryType?: DietaryType;
  isAvailable?: boolean;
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
  variants = [],
  addOns = [],
  dietaryType = "unknown",
  isAvailable = true,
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
    if (!isAvailable) return;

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
        contentFit="cover"
        cachePolicy="memory-disk"
        transition={160}
        priority="low"
        loading="lazy"
        accessibilityLabel={name}
      />
    );
  };

  const portionCustomization = customizations.find((customization) =>
    /portion|variant|size|serving/i.test(
      `${customization.id} ${customization.label_en}`
    )
  );
  const variantBadges = Array.from(
    new Set(
      variants.length > 0
        ? variants.map((variant) => variant.name)
        : portionCustomization
          ? portionCustomization.options.map((option) => option.label_en)
          : servingSize === "family_pack"
            ? [`Family${servingCapacity ? ` · ${servingCapacity} persons` : ""}`]
            : servingSize === "single_plate"
              ? ["Single plate"]
              : []
    )
  ).slice(0, 3);
  const addOnTags = Array.from(
    new Set([
      ...customizations
        .filter((customization) => customization !== portionCustomization)
        .flatMap((customization) =>
          customization.options.map((option) => option.label_en)
        ),
      ...addOns.map((addOn) =>
        addOn.price > 0 ? `${addOn.name} +₹${addOn.price}` : addOn.name
      ),
    ])
  ).slice(0, 3);
  const servingLabel =
    servingSize === "family_pack"
      ? `Family pack${servingCapacity ? ` (${servingCapacity} persons)` : ""}`
      : servingSize === "single_plate"
        ? "Single plate"
        : "Per item";
  const customizationSummary = customizations
    .filter((customization) => customization !== portionCustomization)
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

      <View
        style={[
          styles.imageContainer,
          !isAvailable && styles.soldOutImageContainer,
        ]}
      >
        {renderProductImage()}
        {!isAvailable ? (
          <View style={styles.soldOutBadge}>
            <Text style={styles.soldOutBadgeText}>Sold Out</Text>
          </View>
        ) : null}
      </View>

      <View style={[styles.details, !isAvailable && styles.soldOutDetails]}>
        <View style={styles.tagRow}>
          <View
            style={[
              styles.dietaryTag,
              dietaryType === "veg"
                ? styles.dietaryTagVeg
                : dietaryType === "non_veg"
                  ? styles.dietaryTagNonVeg
                  : styles.dietaryTagUnknown,
            ]}
          >
            {dietaryType === "veg" ? (
              <View
                accessibilityLabel="Vegetarian"
                style={styles.vegMark}
              >
                <View style={styles.vegMarkDot} />
              </View>
            ) : dietaryType === "non_veg" ? (
              <View
                accessibilityLabel="Non-vegetarian"
                style={styles.nonVegMark}
              >
                <View style={styles.nonVegMarkInner} />
                <View style={styles.nonVegMarkDot} />
              </View>
            ) : dietaryType === "both" ? (
              <View accessibilityLabel="Vegetarian or non-vegetarian options" style={styles.bothMark}>
                <View style={styles.bothMarkDot} />
                <View style={styles.bothMarkDot} />
              </View>
            ) : (
              <View style={styles.unknownMark} />
            )}
            <Text style={styles.dietaryTagText}>
              {dietaryType === "veg"
                ? "VEG"
                : dietaryType === "non_veg"
                  ? "NON-VEG"
                  : dietaryType === "both"
                    ? "BOTH OPTIONS"
                    : "DIETARY UNVERIFIED"}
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

        {variantBadges.length > 0 || addOnTags.length > 0 ? (
          <View style={styles.detailTags}>
            {variantBadges.map((badge) => (
              <Text key={`variant-${badge}`} style={styles.variantBadge}>
                {badge}
              </Text>
            ))}
            {addOnTags.map((tag) => (
              <Text key={`addon-${tag}`} style={styles.addOnTag} numberOfLines={1}>
                {tag}
              </Text>
            ))}
          </View>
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
          <View>
            <Text style={styles.basePriceLabel}>Base price</Text>
            <Text style={[styles.price, !isAvailable && styles.soldOutText]}>
              ₹{price}
            </Text>
          </View>
          <TouchableOpacity
            accessibilityRole="button"
            accessibilityLabel={
              isAvailable ? `Customize ${name}` : `${name} is sold out`
            }
            accessibilityState={{ disabled: !isAvailable }}
            disabled={!isAvailable}
            style={[
              styles.addButton,
              !isAvailable && styles.addButtonDisabled,
            ]}
            activeOpacity={0.85}
            onPress={handleOpenCustomization}
          >
            {isAvailable ? (
              <>
                <Ionicons name="add" size={18} color={ThemeTokens.onPrimary} />
                <Text style={styles.addButtonText}>Customize</Text>
              </>
            ) : (
              <Text style={styles.addButtonText}>Sold Out</Text>
            )}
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
  soldOutImageContainer: {
    opacity: 0.62,
    backgroundColor: "#E5E7EB",
  },
  soldOutBadge: {
    position: "absolute",
    left: 6,
    right: 6,
    top: 6,
    alignItems: "center",
    paddingVertical: 5,
    borderRadius: Radius.pill,
    backgroundColor: "#6B7280",
  },
  soldOutBadgeText: {
    color: "#FFFFFF",
    fontSize: 10,
    fontWeight: "800",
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
  soldOutDetails: {
    opacity: 0.65,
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
  vegMark: {
    width: 8,
    height: 8,
    borderRadius: 1,
    borderWidth: 1,
    borderColor: "#166534",
    alignItems: "center",
    justifyContent: "center",
  },
  vegMarkDot: {
    width: 3,
    height: 3,
    borderRadius: 2,
    backgroundColor: "#166534",
  },
  nonVegMark: {
    width: 0,
    height: 0,
    borderLeftWidth: 6,
    borderRightWidth: 6,
    borderBottomWidth: 11,
    borderLeftColor: "transparent",
    borderRightColor: "transparent",
    borderBottomColor: "#B91C1C",
  },
  nonVegMarkInner: {
    position: "absolute",
    left: -4,
    top: 3,
    width: 0,
    height: 0,
    borderLeftWidth: 4,
    borderRightWidth: 4,
    borderBottomWidth: 7,
    borderLeftColor: "transparent",
    borderRightColor: "transparent",
    borderBottomColor: "#FFFFFF",
  },
  nonVegMarkDot: {
    position: "absolute",
    left: -1,
    top: 6,
    width: 2,
    height: 2,
    borderRadius: 1,
    backgroundColor: "#B91C1C",
  },
  unknownMark: {
    width: 8,
    height: 8,
    borderRadius: 1,
    borderWidth: 1,
    borderColor: "#6B7280",
  },
  dietaryTagUnknown: {
    backgroundColor: "#F3F4F6",
  },
  bothMark: {
    width: 10,
    height: 10,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  bothMarkDot: {
    width: 4,
    height: 4,
    borderRadius: 2,
    backgroundColor: "#475569",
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
  detailTags: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 5,
    marginTop: 6,
  },
  variantBadge: {
    overflow: "hidden",
    borderRadius: Radius.pill,
    paddingHorizontal: 7,
    paddingVertical: 3,
    backgroundColor: "#FFF7ED",
    color: "#9A3412",
    fontSize: 10,
    fontWeight: "800",
  },
  addOnTag: {
    maxWidth: 132,
    overflow: "hidden",
    borderRadius: Radius.pill,
    paddingHorizontal: 7,
    paddingVertical: 3,
    backgroundColor: "#F1F5F9",
    color: "#475569",
    fontSize: 10,
    fontWeight: "700",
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
  basePriceLabel: {
    color: ThemeTokens.textMuted,
    fontSize: 9,
    fontWeight: "700",
  },
  soldOutText: {
    color: "#6B7280",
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
  addButtonDisabled: {
    backgroundColor: "#9CA3AF",
  },
  addButtonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 13,
    fontWeight: "800",
  },
});
