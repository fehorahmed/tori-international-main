<template>
    <div
        v-if="categoryLoading || f_categories?.length"
        id="featured_category"
        class="container custom_container t_cat_container animate__animated animate__fadeInUp mt-4 mb-2"
    >
        <div class="row">
            <div class="col-12 text-center">
                <div>
                    <h3
                        class="text-[20px] md:text-[38px] leading-[20px] md:leading-[50px] text-[#39404a] block mb-0"
                    >
                        Featured categories
                    </h3>
                    <p class="text-[13px] md:text-[18px]">
                        Get Your Desire Product from Featured Categories
                    </p>
                </div>
            </div>
        </div>

        <!-- Slider -->
        <div v-if="!categoryLoading">
            <Swiper
                :modules="modules"
                :slides-per-view="3"
                :space-between="10"
                :breakpoints="{
                    640: { slidesPerView: 4, spaceBetween: 10 },
                    768: { slidesPerView: 6, spaceBetween: 15 },
                    1024: { slidesPerView: 8, spaceBetween: 20 },
                    1280: { slidesPerView: 10, spaceBetween: 20 },
                }"
                :navigation="true"
                :autoplay="{ delay: 3000, disableOnInteraction: false }"
                :observer="true"
                :observe-parents="true"
                class="my-6"
            >
                <SwiperSlide
                    v-for="category in f_categories"
                    :key="category.id"
                >
                    <router-link
                        :to="{ name: 'products', params: { slug: category.slug } }"
                        class="category-card bg-white rounded-[5px] shadow-sm hover:shadow-md transition"
                    >
                        <img
                            :src="categoryImage(category.image)"
                            class="category-image"
                            alt=""
                            @error="showImageFallback"
                        />
                        <span class="category-name text-[10px] md:text-xs text-uppercase">
                            {{ category.name }}
                        </span>
                    </router-link>
                </SwiperSlide>
            </Swiper>
        </div>

        <!-- Skeleton Loader -->
        <div v-else class="grid grid-cols-3 gap-4 md:grid-cols-6">
            <div
                v-for="n in 6"
                :key="n"
                class="bg-white rounded shadow p-3 animate-pulse"
            >
                <div class="category-image bg-gray-300 rounded"></div>
                <div class="bg-gray-300 h-4 w-3/4 mx-auto mt-3 rounded"></div>
            </div>
        </div>
    </div>
</template>

<script>
import { Autoplay, Navigation, Pagination } from "swiper/modules"; // ✅ import modules
import { Swiper, SwiperSlide } from "swiper/vue";
import { mapGetters } from "vuex";

// Swiper styles
import "swiper/css";
import "swiper/css/navigation";
import "swiper/css/pagination";

const categoryImageFallback = "/img/no-image.webp";

export default {
    name: "FeaturedCategory",
    components: { Swiper, SwiperSlide },
    setup() {
        // Pass modules directly to Swiper via :modules
        const modules = [Navigation, Pagination, Autoplay];
        return { modules };
    },
    computed: {
        ...mapGetters("home", ["f_categories", "categoryLoading"]),
    },
    methods: {
        categoryImage(path) {
            if (!path) return categoryImageFallback;
            if (/^(https?:)?\/\//i.test(path)) return path;

            return `/${path.replace(/^\/+/, "")}`;
        },
        showImageFallback(event) {
            const image = event.currentTarget;
            if (image.getAttribute("src") !== categoryImageFallback) {
                image.src = categoryImageFallback;
            }
        },
    },
};
</script>
<style>
#featured_category .category-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 10px 6px 8px;
    text-align: center;
    color: #4b5563;
}

#featured_category .category-image {
    display: block;
    width: 100%;
    height: clamp(72px, 7vw, 104px);
    object-fit: contain;
}

#featured_category .category-name {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 2.5em;
    line-height: 1.25;
    overflow-wrap: anywhere;
}

#featured_category .category-card:hover,
#featured_category .category-card:focus-visible {
    color: var(--primary-color);
}

#featured_category .swiper-button-prev:after,
#featured_category .swiper-button-next:after {
    font-size: 20px;
    color: var(--primary-color);
}
#featured_category .swiper-button-next,
#featured_category .swiper-button-prev {
    color: #fff;
    width: 40px;
    height: 40px;
    background: rgba(0, 0, 0, 0.1);
    border-radius: 50%;
    transition: all 0.3s ease;
}

#featured_category .swiper-button-next:hover,
#featured_category .swiper-button-prev:hover {
    background: var(--primary-color) !important;
}
#featured_category .swiper-button-next:hover:after,
#featured_category .swiper-button-prev:hover:after {
    color: #fff !important;
}
#featured_category .swiper-button-prev {
    left: 0px;
}

#featured_category .swiper-button-next {
    right: 0px;
}
</style>
