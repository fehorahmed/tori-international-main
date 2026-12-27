<template>
  <div class="flex items-center justify-between gap-1 pb-1">
    <div class="flex shrink-0 items-center gap-1">
      <ul class="flex text-yellow-500">
        <li v-for="i in 5" :key="i">
          <i :class="i <= product.rating ? 'fas fa-star' : 'far fa-star'"></i>
        </li>
      </ul>
      <span class="ml-1 text-sm text-gray-600">({{ product.total_review }})</span>
    </div>
    <RouterLink v-if="showJoinLink" :to="{ name: 'register' }"
      class="inline-flex rounded border border-primary_color px-2 py-0.5 text-center text-[11px] font-semibold leading-tight text-primary_color hover:bg-primary_color hover:text-white"
      @click.stop>
      Register Member
    </RouterLink>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useStore } from 'vuex';

const props = defineProps({ product: { type: Object, required: true } });
const store = useStore();
const showJoinLink = computed(() => !store.getters['auth/isLoggedIn']
  && props.product.membership_discount_enabled === true
  && props.product.member_discount_visible === true);
</script>
