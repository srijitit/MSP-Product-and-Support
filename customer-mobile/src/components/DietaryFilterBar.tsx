import { StyleSheet, Text, TouchableOpacity, View } from "react-native";
import { Radius, ThemeTokens } from "../constants/theme";
import type { DietaryFilter } from "../services/menu-filter";

type DietaryFilterBarProps = {
  value: DietaryFilter;
  onChange: (filter: DietaryFilter) => void;
};

const filters: { value: DietaryFilter; label: string }[] = [
  { value: "all", label: "All" },
  { value: "veg", label: "Pure Veg Only" },
  { value: "non_veg", label: "Non-Veg" },
];

export default function DietaryFilterBar({
  value,
  onChange,
}: DietaryFilterBarProps) {
  return (
    <View style={styles.row} accessibilityRole="radiogroup">
      {filters.map((filter) => {
        const selected = value === filter.value;

        return (
          <TouchableOpacity
            key={filter.value}
            accessibilityRole="radio"
            accessibilityState={{ selected }}
            onPress={() => onChange(filter.value)}
            style={[styles.filter, selected && styles.filterSelected]}
          >
            <Text
              style={[
                styles.filterText,
                selected && styles.filterTextSelected,
              ]}
            >
              {filter.label}
            </Text>
          </TouchableOpacity>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    paddingTop: 10,
  },
  filter: {
    minHeight: 34,
    justifyContent: "center",
    paddingHorizontal: 11,
    borderRadius: Radius.pill,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
  },
  filterSelected: {
    borderColor: ThemeTokens.primary,
    backgroundColor: ThemeTokens.primary,
  },
  filterText: {
    color: ThemeTokens.textMuted,
    fontSize: 12,
    fontWeight: "700",
  },
  filterTextSelected: {
    color: ThemeTokens.onPrimary,
  },
});
