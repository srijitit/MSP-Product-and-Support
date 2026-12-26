import assert from "node:assert/strict";
import { describe, it } from "node:test";
import {
  calculateCartItemCount,
  calculateCartSubtotal,
  decrementCartItem,
  incrementCartItem,
  removeCartItem,
} from "./cart-calculations";

const items = [
  {
    id: 1,
    price: 120,
    quantity: 2,
  },
  {
    id: 2,
    price: 80,
    quantity: 1,
    configurationKey: "2:full:",
  },
];

describe("cart calculations", () => {
  it("calculates subtotal and item count", () => {
    assert.equal(calculateCartSubtotal(items), 320);
    assert.equal(calculateCartItemCount(items), 3);
  });

  it("increments and decrements a configured cart item", () => {
    const incremented = incrementCartItem(items, "2:full:");
    assert.equal(incremented[1]?.quantity, 2);

    const decremented = decrementCartItem(incremented, "2:full:");
    assert.equal(decremented[1]?.quantity, 1);
  });

  it("removes an item when decrementing its final quantity", () => {
    const result = decrementCartItem(items, "2:full:");
    assert.equal(result.length, 1);
    assert.equal(result[0]?.id, 1);
  });

  it("removes a configured cart item by configuration key", () => {
    const result = removeCartItem(items, "2:full:");
    assert.deepEqual(
      result.map((item) => item.id),
      [1]
    );
  });
});
