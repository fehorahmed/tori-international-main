<template>
  <div class="product-carousel">
    <Swiper
      :modules="[Navigation, Zoom, A11y]"
      :navigation="imageSources.length > 1"
      :zoom="true"
      class="main-swiper"
      @swiper="swiper = $event"
      @slide-change="activeIndex = $event.activeIndex"
    >
      <SwiperSlide v-for="(src, index) in imageSources" :key="src">
        <div class="swiper-zoom-container">
          <img
            :src="src"
            :alt="imageSources.length > 1 ? `${productName} (image ${index + 1})` : productName"
            :loading="index === 0 ? 'eager' : 'lazy'"
            class="main-image"
          />
        </div>
      </SwiperSlide>
    </Swiper>

    <div v-if="imageSources.length > 1" class="gallery-thumbnails" role="group" aria-label="Product images">
      <button
        v-for="(src, index) in imageSources"
        :key="src"
        type="button"
        :aria-label="`Show image ${index + 1}`"
        :aria-pressed="activeIndex === index"
        @click="swiper?.slideTo(index)"
      >
        <img :src="src" alt="" loading="lazy" />
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, shallowRef } from "vue";
import { Swiper, SwiperSlide } from "swiper/vue";
import { A11y, Navigation, Zoom } from "swiper/modules";

import "swiper/css";
import "swiper/css/navigation";
import "swiper/css/zoom";

const props = defineProps({
  images: {
    type: Array,
    default: () => [],
  },
  mainImage: {
    type: String,
    default: "",
  },
  productName: {
    type: String,
    default: "Product",
  },
});

const swiper = shallowRef(null);
const activeIndex = ref(0);

const imageSources = computed(() => {
  const paths = [props.mainImage, ...props.images.map(({ path }) => path)]
    .filter(Boolean)
    .map((path) => new URL(path, window.location.origin).href);

  return paths.length ? [...new Set(paths)] : ["/img/no-image.webp"];
});
</script>

<style scoped>
.product-carousel {
  width: 100%;
  max-width: 500px;
  margin: auto;
}

.main-swiper {
  width: 100%;
  aspect-ratio: 1;
}

.main-image {
  width: 100%;
  height: 100%;
  object-fit: contain;
  cursor: zoom-in;
}

.gallery-thumbnails {
  display: flex;
  gap: 8px;
  margin-top: 10px;
  padding: 2px;
  overflow-x: auto;
}

.gallery-thumbnails button {
  flex: 0 0 auto;
  width: clamp(52px, 15vw, 72px);
  aspect-ratio: 1;
  padding: 2px;
  border: 1px solid #ddd;
  border-radius: 4px;
}

.gallery-thumbnails button[aria-pressed="true"] {
  border-color: currentColor;
}

.gallery-thumbnails img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}
</style>
