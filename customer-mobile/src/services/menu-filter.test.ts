import assert from "node:assert/strict";
import { describe, it } from "node:test";
import { filterMenuByDiet } from "./menu-filter";

const products = [
  { id: 1, dietary_type: "veg" as const },
  { id: 2, dietary_type: "non_veg" as const },
  { id: 3, dietary_type: "both" as const },
  { id: 4, dietary_type: "unknown" as const },
];

describe("menu dietary filter", () => {
  it("keeps all menu items in the All view", () => {
    assert.deepEqual(filterMenuByDiet(products, "all"), products);
  });

  it("includes only explicitly vegetarian items in Pure Veg Only", () => {
    assert.deepEqual(filterMenuByDiet(products, "veg"), [products[0]]);
  });

  it("includes only explicitly non-vegetarian items in Non-Veg", () => {
    assert.deepEqual(filterMenuByDiet(products, "non_veg"), [products[1]]);
  });
});
