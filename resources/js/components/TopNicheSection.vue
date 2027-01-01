<template>
   <div v-if="topNicheLoading || availableSections.length" class="container custom_container t_pro_container animate__animated animate__fadeInUp">
      <div class="row">
        <!-- Title -->
        <div class="text-center mb-6 col-12">
          <h1 class="text-2xl md:text-4xl text-gray-800">Browse By Top Niche</h1>
        </div>
      </div>
        <!-- Filters -->
        <div v-if="availableSections.length" class="flex justify-center mb-2 bg-gray-50 py-3">
          <ul class="flex flex-wrap justify-center gap-2 sm:gap-4">
            <li v-for="section in availableSections" :key="section.id">
              <button
                :class="['flex items-center space-x-2 px-2 py-2 rounded', section.id !== 'sales' && 'sm:px-4', section === selectedSection ? 'bg-primary_color text-white' : 'bg-white text-gray-700 shadow']"
                @click="activeSection = section.id"
              >
                <i :class="['fa', section.icon]"></i>
                <span>{{ section.label }}</span>
              </button>
            </li>
          </ul>
        </div>

        <!-- Products Grid -->
        <div class="storefront-product-grid">
            <ProductCard v-if="selectedSection" :products="selectedSection.products" />
            <ProductCardSkelton v-else v-for="n in 6" :key="n"/>
        </div>
      
    </div>
</template>

<script>
import { mapGetters, mapActions } from "vuex";
import ProductCard from "./ProductCard.vue";
import ProductCardSkelton from "./ProductCardSkelton.vue";

export default {
  name: "TopNicheSection",
  data() {
    return {
      activeSection: "sales",
    };
  },
  computed: {
    ...mapGetters("home", [
      "topSalesProducts",
      "topRatingProducts",
      "topDiscountProducts",
      "topNicheLoading",
    ]),
    availableSections() {
      return [
        { id: "sales", label: "Top Sales", icon: "fa-dollar-sign", products: this.topSalesProducts },
        { id: "rating", label: "Top Rating", icon: "fa-star", products: this.topRatingProducts },
        { id: "discount", label: "Top Discount", icon: "fa-percent", products: this.topDiscountProducts },
      ].filter(section => section.products?.length);
    },
    selectedSection() {
      return this.availableSections.find(section => section.id === this.activeSection)
        ?? this.availableSections[0];
    },
  },
  methods: {
    ...mapActions("home", ["fetchTopNiche"]),
  },
  components: {
    ProductCard,
    ProductCardSkelton,
  },
  mounted() {
    this.fetchTopNiche();
  },
};
</script>

