import type { DietaryType } from "./api";

export type DietaryFilter = "all" | "veg" | "non_veg";

export const filterMenuByDiet = <T extends { dietary_type: DietaryType }>(
  products: T[],
  filter: DietaryFilter
): T[] => {
  if (filter === "all") return products;

  return products.filter((product) => product.dietary_type === filter);
};
