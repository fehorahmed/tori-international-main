<template>
  <div class="product-card-actions grid grid-cols-2 gap-1.5">
    <button
      type="button"
      :disabled="cartLoading || buying"
      @click="addToCart(product)"
      class="flex min-h-9 items-center justify-center gap-1 whitespace-nowrap rounded-md border border-transparent bg-[#e8e8e8] px-1 text-xs font-medium text-[#39404a] transition-colors enabled:hover:bg-gray-300 disabled:opacity-60 sm:text-sm"
    >
      <i class="fas fa-shopping-basket hidden sm:inline-block" aria-hidden="true"></i> Add
    </button>
    <button
      type="button"
      :disabled="cartLoading || buying"
      :aria-busy="buying"
      @click="buyNow"
      class="min-h-9 whitespace-nowrap rounded-md border border-transparent bg-primary_color px-1 text-xs font-semibold text-[#29221e] transition-colors enabled:hover:bg-[#ed661c] disabled:opacity-60 sm:text-sm"
    >
      Buy Now
    </button>
  </div>
</template>

<script>
import { mapActions, mapGetters } from "vuex";

export default {
  name: "ProductCardActions",
  props: {
    product: { type: Object, required: true },
  },
  data() {
    return { buying: false };
  },
  computed: {
    ...mapGetters("cart", ["cartLoading"]),
  },
  methods: {
    ...mapActions("cart", ["addToCart"]),
    async buyNow() {
      if (this.cartLoading || this.buying) return;

      this.buying = true;
      try {
        if (await this.addToCart(this.product)) {
          await this.$router.push({ name: "checkout" });
        }
      } finally {
        this.buying = false;
      }
    },
  },
};
</script>
