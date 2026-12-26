import assert from "node:assert/strict";
import { describe, it } from "node:test";
import { getResponsiveLayout } from "./layout";

describe("responsive layout", () => {
  it("uses compact dimensions at 360px", () => {
    const layout = getResponsiveLayout(360);

    assert.equal(layout.compact, true);
    assert.equal(layout.horizontalPadding, 14);
    assert.equal(layout.cardImageSize, 68);
    assert.equal(layout.contentWidth, 332);
  });

  it("uses standard dimensions above 360px", () => {
    const layout = getResponsiveLayout(390);

    assert.equal(layout.compact, false);
    assert.equal(layout.horizontalPadding, 20);
    assert.equal(layout.cardImageSize, 75);
  });
});
