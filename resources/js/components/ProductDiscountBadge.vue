<template>
  <span v-if="discountPercent > 0"
    class="discount-badge pointer-events-none absolute right-1 top-1 z-10 flex flex-col items-center justify-center bg-red-600 text-center font-bold leading-none text-white sm:right-2 sm:top-2">
    <span>{{ discountPercent }}%</span>
    <span class="mt-0.5 text-[9px]">OFF</span>
  </span>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({ product: { type: Object, required: true } });

const discountPercent = computed(() => {
  const original = Number(props.product.old_selling_price);
  const selling = Number(props.product.selling_price ?? NaN);
  if (!Number.isFinite(original) || !Number.isFinite(selling) || selling < 0 || original <= selling) {
    return 0;
  }

  return Number(((original - selling) / original * 100).toFixed(2));
});
</script>

<style scoped>
.discount-badge {
  width: 52px;
  height: 52px;
  font-size: 12px;
  clip-path: polygon(
    50% 0%, 61% 11%, 76% 7%, 80% 23%, 95% 29%, 90% 43%,
    100% 55%, 87% 65%, 88% 81%, 72% 84%, 65% 99%, 50% 93%,
    35% 99%, 28% 84%, 12% 81%, 13% 65%, 0% 55%, 10% 43%,
    5% 29%, 20% 23%, 24% 7%, 39% 11%
  );
}
</style>
