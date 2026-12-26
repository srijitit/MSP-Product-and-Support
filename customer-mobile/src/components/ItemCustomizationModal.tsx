import { Ionicons } from "@expo/vector-icons";
import { useContext, useMemo, useState } from "react";
import {
  Modal,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from "react-native";
import { Radius, ThemeTokens } from "../constants/theme";
import { CartContext } from "../context/CartContext";
import type { MenuAddOn, MenuVariant } from "../services/api";

type ItemCustomizationModalProps = {
  visible: boolean;
  id: number;
  name: string;
  price: number;
  image: string;
  variants?: MenuVariant[];
  addOns?: MenuAddOn[];
  onClose: () => void;
  onAdded: () => void;
};

export default function ItemCustomizationModal({
  visible,
  id,
  name,
  price,
  image,
  variants = [],
  addOns = [],
  onClose,
  onAdded,
}: ItemCustomizationModalProps) {
  const cart = useContext(CartContext);
  const [selectedVariantId, setSelectedVariantId] = useState("");
  const [selectedAddOnIds, setSelectedAddOnIds] = useState<string[]>([]);

  const availableVariants = useMemo<MenuVariant[]>(
    () =>
      variants.length > 0
        ? variants
        : [{ id: "regular", name: "Regular", price }],
    [price, variants]
  );

  const selectedVariant =
    availableVariants.find((variant) => variant.id === selectedVariantId) ??
    availableVariants[0];

  const selectedAddOns = addOns.filter((addOn) =>
    selectedAddOnIds.includes(addOn.id)
  );

  const selectedVariantPrice =
    selectedVariant?.priceIsAdjustment
      ? price + selectedVariant.price
      : (selectedVariant?.price ?? price);
  const addOnPrice = selectedAddOns.reduce(
    (total, addOn) => total + addOn.price,
    0
  );
  const finalPrice = selectedVariantPrice + addOnPrice;

  const resetSelections = () => {
    setSelectedVariantId(availableVariants[0]?.id ?? "");
    setSelectedAddOnIds([]);
  };

  const toggleAddOn = (addOnId: string) => {
    setSelectedAddOnIds((current) =>
      current.includes(addOnId)
        ? current.filter((id) => id !== addOnId)
        : [...current, addOnId]
    );
  };

  const handleAdd = () => {
    if (!cart || !selectedVariant) return;

    const sortedAddOnIds = selectedAddOns
      .map((addOn) => addOn.id)
      .sort()
      .join(",");
    const configurationKey = `${id}:${selectedVariant.id}:${sortedAddOnIds}`;

    cart.addToCart({
      id,
      name,
      price: finalPrice,
      image,
      configurationKey,
      configuration: {
        variant: {
          id: selectedVariant.id,
          name: selectedVariant.name,
          price: selectedVariantPrice,
        },
        addOns: selectedAddOns.map((addOn) => ({
          id: addOn.id,
          name: addOn.name,
          price: addOn.price,
        })),
      },
    });

    onAdded();
    onClose();
  };

  return (
    <Modal
      visible={visible}
      animationType="slide"
      transparent
      statusBarTranslucent
      onRequestClose={onClose}
      onShow={resetSelections}
    >
      <View style={styles.backdrop}>
        <TouchableOpacity
          accessibilityLabel="Close item customization"
          accessibilityRole="button"
          style={styles.backdropButton}
          activeOpacity={1}
          onPress={onClose}
        />

        <View style={styles.sheet}>
          <View style={styles.handle} />
          <View style={styles.header}>
            <View style={styles.headerText}>
              <Text style={styles.title}>Customize {name}</Text>
              <Text style={styles.subtitle}>
                Choose a portion and optional add-ons
              </Text>
            </View>
            <TouchableOpacity
              accessibilityLabel="Close"
              accessibilityRole="button"
              style={styles.closeButton}
              onPress={onClose}
            >
              <Ionicons name="close" size={22} color={ThemeTokens.text} />
            </TouchableOpacity>
          </View>

          <ScrollView
            showsVerticalScrollIndicator={false}
            contentContainerStyle={styles.content}
          >
            <Text style={styles.sectionTitle}>Portion / variant</Text>
            {availableVariants.map((variant) => {
              const isSelected = selectedVariant?.id === variant.id;
              const variantPrice =
                variant.priceIsAdjustment
                  ? price + variant.price
                  : variant.price;

              return (
                <TouchableOpacity
                  key={variant.id}
                  accessibilityRole="radio"
                  accessibilityState={{ selected: isSelected }}
                  style={[
                    styles.optionRow,
                    isSelected && styles.optionRowSelected,
                  ]}
                  onPress={() => setSelectedVariantId(variant.id)}
                >
                  <View
                    style={[
                      styles.radio,
                      isSelected && styles.radioSelected,
                    ]}
                  >
                    {isSelected && <View style={styles.radioDot} />}
                  </View>
                  <Text style={styles.optionName}>{variant.name}</Text>
                  <Text style={styles.optionPrice}>₹{variantPrice}</Text>
                </TouchableOpacity>
              );
            })}

            {addOns.length > 0 && (
              <>
                <Text style={styles.sectionTitle}>Optional add-ons</Text>
                {addOns.map((addOn) => {
                  const isSelected = selectedAddOnIds.includes(addOn.id);

                  return (
                    <TouchableOpacity
                      key={addOn.id}
                      accessibilityRole="checkbox"
                      accessibilityState={{ checked: isSelected }}
                      style={[
                        styles.optionRow,
                        isSelected && styles.optionRowSelected,
                      ]}
                      onPress={() => toggleAddOn(addOn.id)}
                    >
                      <View
                        style={[
                          styles.checkbox,
                          isSelected && styles.checkboxSelected,
                        ]}
                      >
                        {isSelected && (
                          <Ionicons
                            name="checkmark"
                            size={15}
                            color={ThemeTokens.onPrimary}
                          />
                        )}
                      </View>
                      <Text style={styles.optionName}>{addOn.name}</Text>
                      <Text style={styles.optionPrice}>+₹{addOn.price}</Text>
                    </TouchableOpacity>
                  );
                })}
              </>
            )}
          </ScrollView>

          <View style={styles.footer}>
            <View>
              <Text style={styles.totalLabel}>Total</Text>
              <Text style={styles.totalPrice}>₹{finalPrice}</Text>
            </View>
            <TouchableOpacity
              accessibilityRole="button"
              style={styles.addButton}
              onPress={handleAdd}
            >
              <Text style={styles.addButtonText}>Add to cart</Text>
            </TouchableOpacity>
          </View>
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    justifyContent: "flex-end",
    backgroundColor: "rgba(0,0,0,0.45)",
  },
  backdropButton: {
    flex: 1,
  },
  sheet: {
    maxHeight: "82%",
    backgroundColor: ThemeTokens.surface,
    borderTopLeftRadius: Radius.lg,
    borderTopRightRadius: Radius.lg,
    paddingHorizontal: 20,
    paddingBottom: 20,
  },
  handle: {
    width: 42,
    height: 4,
    borderRadius: Radius.pill,
    backgroundColor: ThemeTokens.border,
    alignSelf: "center",
    marginTop: 10,
  },
  header: {
    flexDirection: "row",
    alignItems: "center",
    paddingVertical: 16,
  },
  headerText: {
    flex: 1,
  },
  title: {
    color: ThemeTokens.text,
    fontSize: 20,
    fontWeight: "800",
  },
  subtitle: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    marginTop: 4,
  },
  closeButton: {
    width: 36,
    height: 36,
    borderRadius: Radius.pill,
    backgroundColor: ThemeTokens.background,
    alignItems: "center",
    justifyContent: "center",
  },
  content: {
    paddingBottom: 18,
  },
  sectionTitle: {
    color: ThemeTokens.text,
    fontSize: 14,
    fontWeight: "800",
    marginTop: 10,
    marginBottom: 8,
  },
  optionRow: {
    minHeight: 52,
    borderRadius: Radius.md,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    flexDirection: "row",
    alignItems: "center",
    paddingHorizontal: 12,
    marginBottom: 8,
  },
  optionRowSelected: {
    borderColor: ThemeTokens.primary,
    backgroundColor: ThemeTokens.primarySoft,
  },
  radio: {
    width: 20,
    height: 20,
    borderRadius: 10,
    borderWidth: 2,
    borderColor: ThemeTokens.textMuted,
    alignItems: "center",
    justifyContent: "center",
  },
  radioSelected: {
    borderColor: ThemeTokens.primary,
  },
  radioDot: {
    width: 10,
    height: 10,
    borderRadius: 5,
    backgroundColor: ThemeTokens.primary,
  },
  checkbox: {
    width: 20,
    height: 20,
    borderRadius: 4,
    borderWidth: 2,
    borderColor: ThemeTokens.textMuted,
    alignItems: "center",
    justifyContent: "center",
  },
  checkboxSelected: {
    borderColor: ThemeTokens.primary,
    backgroundColor: ThemeTokens.primary,
  },
  optionName: {
    flex: 1,
    color: ThemeTokens.text,
    fontSize: 14,
    fontWeight: "700",
    marginHorizontal: 10,
  },
  optionPrice: {
    color: ThemeTokens.primary,
    fontSize: 14,
    fontWeight: "800",
  },
  footer: {
    borderTopWidth: 1,
    borderTopColor: ThemeTokens.border,
    paddingTop: 16,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  totalLabel: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
  },
  totalPrice: {
    color: ThemeTokens.primary,
    fontSize: 22,
    fontWeight: "800",
  },
  addButton: {
    minWidth: 150,
    height: 52,
    borderRadius: Radius.md,
    backgroundColor: ThemeTokens.primary,
    alignItems: "center",
    justifyContent: "center",
  },
  addButtonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 15,
    fontWeight: "800",
  },
});
