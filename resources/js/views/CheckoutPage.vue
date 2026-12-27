<template>
  <div>
    <!-- header -->
    <Header />

    <div id="checkout_page" class="checkout-page animate__animated animate__fadeInUp py-6 bg-gray-50 min-h-screen">
      <div class="container mx-auto">
        <div class="flex flex-col lg:flex-row gap-6">

          <!-- Cart Items -->
          <div class="flex-1">
            <div class="bg-white rounded-2xl shadow-md p-6">
              <h5 class="text-xl font-semibold mb-2 flex items-center gap-2">
                <i class="fas fa-shopping-basket"></i> Products
              </h5>

              <div>
                <!-- Cart Items List -->
                <div v-if="!cartLoading && totalCartItem > 0" class="space-y-4">
                  <div
                    v-for="item in checkoutItems"
                    :key="item.id"
                    class="flex flex-col sm:flex-row items-center justify-between border rounded-xl p-4 shadow-sm hover:shadow-md transition"
                  >
                    <!-- Image -->
                    <div class="w-20 h-20 flex-shrink-0">
                      <img :src="item?.product?.image" class="w-full h-full object-cover rounded-lg border" :alt="item.name" />
                    </div>

                    <!-- Details -->
                    <div class="flex-1 px-4 mt-3 sm:mt-0">
                      <h6 class="text-gray-800 font-semibold">{{ item?.product?.name }}</h6>
                      <div class="text-sm text-gray-500 mt-1">Unit Price: ৳{{ item.old_price }}</div>
                      <div class="text-sm text-primary_color mt-1">Discount: {{ item.discount_percent }}% (৳{{ item.discount }})</div>
                      <div v-if="Number(item.member_discount) > 0" class="text-sm text-primary_color">Member discount: ৳{{ item.member_discount }} per unit</div>
                    </div>

                    <!-- Quantity & Total -->
                    <div class="flex flex-col items-end mt-3 sm:mt-0 space-y-2">
                      <div class="flex items-center space-x-2">
                        <button
                          class="w-8 h-8 flex items-center justify-center rounded-md bg-gray-100 text-gray-600 hover:bg-primary_color hover:text-white transition"
                          :disabled="item.quantity <= 1"
                          @click="decreaseQuantity(item.product_id, item.quantity)"
                        >
                          <i class="fa fa-minus text-xs"></i>
                        </button>
                        <span class="w-10 h-8 flex items-center justify-center rounded-md bg-gray-50 text-primary_color font-semibold">
                          {{ item.quantity }}
                        </span>
                        <button
                          class="w-8 h-8 flex items-center justify-center rounded-md bg-gray-100 text-gray-600 hover:bg-primary_color hover:text-white transition"
                          @click="increaseQuantity(item.product_id, item.quantity)"
                        >
                          <i class="fa fa-plus text-xs"></i>
                        </button>
                        <button
                          @click="removeItem(item.product_id)"
                          class="flex items-center justify-center w-8 h-8 bg-black/40 rounded-[8px] origin-center transition-all duration-300 ease-linear"
                        >
                          <span
                          class="w-[32px] h-[32px] text-[18px] leading-[32px] text-center rounded-[5px] inline-block text-[#ff3838] bg-white/90 transition-all duration-300 ease-linear cursor-pointer hover:text-white hover:bg-[#ff3838]"
                          >
                          <i class="fa fa-trash-alt"></i>
                          </span>
                        </button>
                      </div>
                      <div class="text-lg font-semibold text-primary_color">
                        ৳{{ (item.price * item.quantity) }}
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Loading Skeleton -->
                <div v-else-if="cartLoading" class="space-y-4">
                  <div
                    v-for="n in 3"
                    :key="n"
                    class="flex items-center justify-between border rounded-xl p-4 shadow-sm animate-pulse"
                  >
                    <div class="w-20 h-20 bg-gray-200 rounded-lg"></div>
                    <div class="flex-1 px-4 space-y-2">
                      <div class="h-4 bg-gray-200 rounded w-3/4"></div>
                      <div class="h-3 bg-gray-200 rounded w-1/2"></div>
                      <div class="h-3 bg-gray-200 rounded w-1/3"></div>
                    </div>
                    <div class="flex flex-col items-end space-y-2">
                      <div class="flex items-center space-x-2">
                        <div class="w-8 h-8 bg-gray-200 rounded"></div>
                        <div class="w-10 h-8 bg-gray-200 rounded"></div>
                        <div class="w-8 h-8 bg-gray-200 rounded"></div>
                      </div>
                      <div class="h-4 w-16 bg-gray-200 rounded"></div>
                    </div>
                  </div>
                </div>

                <!-- Empty Cart -->
                <div v-else class="text-center text-gray-500 py-10">
                  <p>Your cart is empty.</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Checkout Form -->
          <div class="w-full lg:w-1/3">
            <div class="bg-white rounded-2xl shadow-md p-6 space-y-5">
              <h5 class="text-xl font-semibold flex items-center gap-2 mb-4">
                <i class="fas fa-shipping-fast"></i> Delivery Info
              </h5>

              <form @submit.prevent="placeOrder" class="space-y-4">

                <!-- Name -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                  <input
                    v-model="form.name"
                    type="text"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring focus:ring-green-200"
                    required
                  />
                </div>

                <!-- Mobile -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Mobile No</label>
                  <input
                    v-model="form.mobile"
                    type="text"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring focus:ring-green-200"
                    required
                  />
                </div>

                <!-- Address: same location hierarchy as registration -->
                <div v-for="field in addressFields" :key="field.key">
                  <label :for="field.key" class="block text-sm font-medium text-gray-700 mb-1">{{ field.label }}{{ field.required ? ' *' : ' (Optional)' }}</label>
                  <select :id="field.key" v-model="location[field.key]" @change="locationChanged(field.key)" :disabled="!field.enabled" :required="field.required" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    <option value="">Select {{ field.label }}</option>
                    <option v-for="option in field.options" :key="option.value || option.id" :value="option.value || option.id">{{ option.name }}</option>
                  </select>
                </div>
                <div>
                  <label for="delivery-method" class="block text-sm font-medium text-gray-700 mb-1">Delivery Method</label>
                  <select id="delivery-method" v-model="deliveryMethod" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    <option value="courier">Courier Delivery</option>
                    <option value="pickup">Agent Point</option>
                  </select>
                </div>
                <p v-if="deliveryMethod === 'pickup' && !pickupUpazilaId" class="text-sm text-gray-600">Select an upazila above to see its agent points.</p>
                <div v-if="pickupUpazilaId">
                  <label for="pickup-point" class="block text-sm font-medium text-gray-700 mb-1">Agent Point *</label>
                  <select id="pickup-point" v-model="pickupPointId" :disabled="pickupPointsLoading || !pickupPoints.length" required class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    <option value="">Select an agent point</option>
                    <option v-for="point in pickupPoints" :key="point.id" :value="point.id">{{ point.name }} — {{ point.address }}</option>
                  </select>
                  <p v-if="selectedPickupPoint" class="mt-1 break-words text-sm text-gray-600">{{ selectedPickupPoint.address }}</p>
                  <p v-if="pickupPointsLoading" role="status" class="mt-1 text-sm text-gray-600">Loading agent points…</p>
                  <p v-else-if="pickupPointsError" role="alert" class="mt-1 text-sm text-red-600">
                    Unable to load agent points. <button type="button" class="underline" @click="loadPickupPoints">Try again</button>
                  </p>
                  <p v-else-if="!pickupPoints.length" class="mt-1 text-sm text-gray-600">No agent points are available in this upazila. Choose Courier Delivery.</p>
                  <p v-else-if="!selectedPickupPoint" class="mt-1 text-sm text-amber-700">Select an agent point to place your order.</p>
                </div>

                <div v-if="deliveryMethod === 'courier'"><label class="block text-sm font-medium text-gray-700 mb-1">Address details *</label><textarea v-model="form.address" rows="3" maxlength="500" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm" required></textarea></div>
                <p v-if="locationError" class="text-sm text-red-600" role="alert">{{ locationError }}</p>
                <p v-if="deliveryCharge === null" class="text-sm text-amber-700">Delivery charge is unavailable for this location.</p>

                <!-- Payment -->
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                  <select v-model="paymentMethod" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring focus:ring-green-200">
                    <option value="cod" :disabled="requiresAccountPayment">{{ deliveryMethod === 'pickup' ? 'Cash on Agent Point' : 'Cash on Delivery' }}</option>
                    <option value="membership" :disabled="!membershipSavings">Membership Account Balance</option>
                    <option value="points" :disabled="!membershipPoints?.enabled">Membership Points (MRP only)</option>
                    <option value="bkash" disabled>bKash (Unavailable)</option>
                    <option value="card" disabled>Credit/Debit Card (Unavailable)</option>
                  </select>
                </div>

                <p v-if="requiresAccountPayment" class="text-sm font-semibold text-amber-700" role="status">Cash on Delivery is unavailable because your cart contains a member-discount or Special Offer product. Pay with Membership Account Balance, or use Membership Points at MRP (including delivery).</p>
                <p v-if="membershipSavings" class="text-sm font-bold text-gray-600">Membership balance: Tk {{ membershipSavings.balance }} · Available: Tk {{ membershipSavings.available_balance }}</p>
                <p v-if="paymentMethod === 'membership'" class="text-sm text-gray-600">The full order total, including delivery, will be deducted immediately. The protected minimum balance is unavailable. Cancelled orders are refunded to the same savings account.</p>

                <p v-if="paymentMethod === 'points'" class="text-sm text-gray-600">
                  Available points: <strong>{{ membershipPoints?.points }}</strong> · 1 point = Tk {{ membershipPoints?.point_value }}.<br>
                  Products and packages are charged at MRP. No product, member, special offer or coupon discount applies. Delivery is included.
                  <br>Required: <strong>{{ requiredPoints }} points</strong> (rounded up to 6 decimal places). Cancelled orders return the exact points paid.
                </p>

                <p v-if="paymentMethod === 'points' && !enoughPoints" class="text-sm font-semibold text-red-600">Insufficient points for this order including delivery.</p>
                <!-- Coupon -->
                <p v-if="paymentMethod !== 'points' && $store.getters['cart/membershipDiscount']?.enabled" class="text-sm text-gray-600">
                  Membership discount requires a total savings balance of Tk {{ $store.getters['cart/membershipDiscount'].minimum_balance }} before payment.
                  {{ $store.getters['cart/membershipDiscount'].eligible ? 'Eligible member pricing is applied where better than general discount.' : 'General product discounts still apply; member discounts are unavailable.' }}
                </p>

                <div v-if="paymentMethod !== 'points'">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Coupon Code </label>
                  <div class="flex flex-wrap gap-2">
                    <input
                      v-model="couponCode"
                      type="text"
                      placeholder="Enter coupon code"
                      class="flex-1 min-w-[150px] rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring focus:ring-green-200"
                    />
                    <button
                      type="button"
                      @click="handleApplyCoupon"
                      class="flex-shrink-0 px-4 py-2 bg-primary_color text-white rounded-lg hover:bg-green-700 transition"
                    >
                      Apply
                    </button>
                    <button
                      v-if="couponDiscount > 0"
                        type="button"
                        @click="handleRemoveCoupon"
                        class="flex-shrink-0 px-2 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 transition"
                      >
                      Remove
                    </button>
                  </div>
                  <p v-if="couponDiscount > 0" class="text-sm text-primary_color mt-1">
                    Coupon applied! You saved ৳{{ couponDiscount }}
                  </p>
                </div>

                <!-- Order Summary -->
                <div class="border-t pt-4 space-y-2 text-sm">
                  <div class="flex justify-between">
                    <span>SubTotal</span>
                    <span class="font-medium">৳{{ cartSubtotal }}</span>
                  </div>
                  <div v-if="checkoutDiscount > 0" class="flex justify-between text-primary_color">
                    <span>Discount</span>
                    <span>- ৳{{ checkoutDiscount }}</span>
                  </div>
				          <div class="flex justify-between">
                    <span>Delivery</span>
                    <span class="font-medium">৳{{ deliveryCharge === null ? '—' : deliveryCharge.toFixed(2) }}</span>
                  </div>
                  <div class="flex justify-between font-bold text-gray-800 text-lg pt-2 border-t">
                    <span>Total</span>
                    <span>৳{{ grandTotal }}</span>
                  </div>
                </div>

                <!-- Submit -->
                <button type="submit" :disabled="placingOrder || !cartItems.length || deliveryCharge === null || (deliveryMethod === 'pickup' && (pickupPointsLoading || !selectedPickupPoint)) || (paymentMethod === 'points' && !enoughPoints)" class="w-full py-2 bg-primary_color text-white rounded-lg font-bold text-lg hover:bg-[#d95513] transition">
                  Place Order
                </button>

              </form>
            </div>
          </div>

        </div>
      </div>
    </div>

    <!-- Footer -->
    <Footer />
  </div>
</template>

<script>
import Swal from "sweetalert2";
import "sweetalert2/dist/sweetalert2.min.css";
import Header from "../components/Header.vue";
import Footer from "../components/Footer.vue";
import { mapGetters, mapActions } from "vuex";
import { useToast } from 'vue-toastification';
import axios from "axios";
import { trackMetaInitiateCheckout } from '../utils/metaPixel';

export default {
  name: "CheckoutPage",
  data() {
    return {
      form: { name: "", mobile: "", address: "" },
      location: { division_id: '', district_id: '', upazila_id: '', area: '', village_id: '' },
      divisions: [], districts: [], upazilas: [], areas: [], villages: [], locationError: '', locationVersion: 0,
      deliveryMethod: 'courier',
      pickupPointId: '',
      pickupPoints: [],
      pickupPointsLoading: false,
      pickupPointsError: false,
      pickupPointsVersion: 0,
      paymentMethod: "cod",
      couponCode: "",
      placingOrder: false,
      membershipSavings: null,
      checkoutTracked: false,
    };
  },
  computed: {
    ...mapGetters("cart", ["cartLoading", "cartItems", "coupon", "totalCartItem", "cartSubtotal", "cartTotal", "cartDiscount", "productDiscount", "couponDiscount", "membershipPoints"]),
    ...mapGetters("auth", ["isLoggedIn","loginUser"]),
    pickupUpazilaId() {
      return this.deliveryMethod === 'pickup' ? this.location.upazila_id : '';
    },
    selectedPickupPoint() {
      return this.pickupPoints.find(point => point.id === this.pickupPointId);
    },
    addressFields() { return [
      {key: 'division_id', label: 'Division', options: this.divisions, enabled: true, required: true},
      {key: 'district_id', label: 'District', options: this.districts, enabled: !!this.location.division_id, required: true},
      {key: 'upazila_id', label: 'Upazila', options: this.upazilas, enabled: !!this.location.district_id, required: true},
      {key: 'area', label: 'Pourashava / Union', options: this.areas, enabled: !!this.location.upazila_id},
      {key: 'village_id', label: 'Village / Road', options: this.villages, enabled: this.location.area.startsWith('union_')},
    ]; },
    deliveryCharge() {
      const chosen = this.location.area.startsWith('pourashava_') ? this.areas.find(x => x.value === this.location.area) : this.upazilas.find(x => String(x.id) === String(this.location.upazila_id));
      return chosen?.delivery_charge == null ? null : Number(chosen.delivery_charge);
    },
    requiresAccountPayment() { return this.cartItems.some(item => item.requires_account_payment === true); },
    checkoutItems() {
      if (this.paymentMethod !== 'points') return this.cartItems;
      return this.cartItems.map(item => ({...item, price: item.old_price, discount: 0, discount_percent: 0, member_discount: 0}));
    },
    checkoutDiscount() { return this.paymentMethod === 'points' ? 0 : Number(this.cartDiscount); },
    requiredPoints() {
      const rate = Math.round(Number(this.membershipPoints?.point_value || 0) * 100);
      const total = Math.round(Number(this.grandTotal) * 100);
      return rate > 0 ? (Math.ceil(total * 1000000 / rate) / 1000000).toFixed(6) : '0.000000';
    },
    enoughPoints() {
      return this.membershipPoints?.enabled && Number(this.membershipPoints.points) >= Number(this.requiredPoints);
    },
    grandTotal() {
      return (parseFloat(this.cartSubtotal) + Number(this.deliveryCharge || 0) - this.checkoutDiscount).toFixed(2);
    }
  },
  watch: {
    pickupUpazilaId() {
      this.pickupPointId = '';
      this.pickupPoints = [];
      this.loadPickupPoints();
    },
    cartItems: {
      handler(items) {
        if (!this.checkoutTracked && items?.length) {
          this.checkoutTracked = true;
          trackMetaInitiateCheckout(items, this.grandTotal);
        }
      },
    },
    requiresAccountPayment: {
      immediate: true,
      handler(required) {
        if (required && this.paymentMethod === 'cod') this.paymentMethod = 'membership';
      }
    },
    coupon: {
      handler(newCoupon) {
        this.couponCode = newCoupon?.code || "";
      },
      immediate: true,
      deep: true
    }
  },
  mounted() {
    this.$store.dispatch('cart/fetchCart');
    this.loadLocations('divisions');
    if (this.isLoggedIn) {
      axios.get('/api/user').then(({ data }) => { this.membershipSavings = data.savings; }).catch(() => { this.membershipSavings = null; });
      this.form.name = this.loginUser.name || "";
      this.form.mobile = this.loginUser.mobile_no || "";
      this.form.address = this.loginUser.address || "";
    }
    if (window.innerWidth > 991) {
      $("#sp_vertical_menu .vertical_menu").insertBefore(
        "#sp_header_top .col-lg-9.text-left"
      );
    }
  },
  methods: {
    async loadPickupPoints() {
      const version = ++this.pickupPointsVersion;
      const upazilaId = this.pickupUpazilaId;
      this.pickupPointsError = false;
      this.pickupPointsLoading = !!upazilaId;
      if (!upazilaId) return;

      try {
        const { data } = await axios.get('/api/checkout-pickup-points', { params: { upazila_id: upazilaId } });
        if (version === this.pickupPointsVersion) {
          this.pickupPoints = data;
          if (!this.selectedPickupPoint) this.pickupPointId = '';
        }
      } catch (_) {
        if (version === this.pickupPointsVersion) {
          this.pickupPoints = [];
          this.pickupPointId = '';
          this.pickupPointsError = true;
        }
      } finally {
        if (version === this.pickupPointsVersion) this.pickupPointsLoading = false;
      }
    },
    async loadLocations(level, parent = null) {
      try {
        const {data} = await axios.get('/api/checkout-locations', {params: {level, parent}});
        this[level] = data; this.locationError = '';
      } catch (_) { this.locationError = 'Unable to load delivery locations. Please try again.'; }
    },
    async locationChanged(field) {
      const keys = ['division_id', 'district_id', 'upazila_id', 'area', 'village_id'];
      const index = keys.indexOf(field);
      for (let i = index + 1; i < keys.length; i++) this.location[keys[i]] = '';
      const lists = ['districts', 'upazilas', 'areas', 'villages'];
      for (let i = index; i < lists.length; i++) this[lists[i]] = [];
      const version = ++this.locationVersion;
      const level = lists[index];
      let parent = this.location[field];
      if (field === 'area') parent = parent.startsWith('union_') ? parent.split('_')[1] : null;
      if (!level || !parent) return;
      try {
        const {data} = await axios.get('/api/checkout-locations', {params: {level, parent}});
        if (version === this.locationVersion) { this[level] = data; this.locationError = ''; }
      } catch (_) { if (version === this.locationVersion) this.locationError = 'Unable to load delivery locations. Please try again.'; }
    },
    ...mapActions("cart", ["updateCart", "removeFromCart", "applyCoupon", "removeCoupon", "clearCartAfterOrder"]),
    increaseQuantity(id, qty) { this.updateCart({ productId: id, quantity: qty + 1 }); },
    decreaseQuantity(id, qty) { if(qty > 1) this.updateCart({ productId: id, quantity: qty - 1 }); },
	  removeItem(id) {
      this.removeFromCart(id);
    },
    async handleApplyCoupon() {
      const toast = useToast();
      if (!this.couponCode) {
        return alert("Enter a coupon code");
      }
      try {
        const response = await axios.post("/api/check-coupon", {
          code: this.couponCode,
          subtotal: this.cartSubtotal - this.cartDiscount,
        });

        if (response.data.success) {
          this.applyCoupon(response.data.coupon); // save coupon in Vuex
          toast.success(response.data.message);
        } else {
          toast.error(response.data.message || "Invalid coupon");
        }
      } catch (err) {
        toast.error(err.response?.data?.message || "Failed to apply coupon");
      }
    },
    async handleRemoveCoupon() {
      try { await this.removeCoupon(); this.couponCode = ""; } 
      catch (err) { alert(err || "Failed to remove coupon"); }
    },
    async placeOrder() {
	  const toast = useToast();
      if (this.placingOrder || !this.cartItems.length) return;
      if (this.deliveryCharge === null) { toast.error('Delivery is not available for this location.'); return; }
      if (this.deliveryMethod === 'pickup' && (this.pickupPointsLoading || !this.selectedPickupPoint)) {
        toast.error('Select an available agent point.');
        return;
      }
      if (this.requiresAccountPayment && this.paymentMethod === 'cod') {
        this.paymentMethod = 'membership';
        toast.error('Select Membership Account Balance or Membership Points for this order.');
        return;
      }
      this.placingOrder = true;
      try {
        if (['membership', 'points'].includes(this.paymentMethod)) {
          const confirmation = await Swal.fire({
            title: 'Confirm your payment',
            text: this.paymentMethod === 'points'
              ? `${this.requiredPoints} points will be deducted for Tk ${this.grandTotal} (MRP plus delivery). No discounts apply.`
              : `Tk ${Number(this.grandTotal).toLocaleString('en-BD', {minimumFractionDigits: 2, maximumFractionDigits: 2})} will be deducted from your membership account to place this order.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Pay & Place Order',
            cancelButtonText: 'Go back',
            confirmButtonColor: getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim() || '#ff792f',
            cancelButtonColor: '#64748b',
            reverseButtons: true,
            focusCancel: true,
            width: 'min(440px, calc(100vw - 32px))',
            padding: '1.5rem',
            customClass: {popup: 'checkout-payment-popup'},
          });
          if (!confirmation.isConfirmed) return;
        }
        const payload = {
          coupon_code: this.paymentMethod === 'points' ? null : this.coupon?.code,
          coupon_discount: this.paymentMethod === 'points' ? 0 : this.couponDiscount,
          point_value: this.paymentMethod === 'points' ? this.membershipPoints?.point_value : null,
          shipping_charge: this.deliveryCharge,
          delivery_method: this.deliveryMethod,
          location: {
            division_id: this.location.division_id, district_id: this.location.district_id, upazila_id: this.location.upazila_id,
            union_id: this.location.area.startsWith('union_') ? this.location.area.split('_')[1] : null,
            pourashava_id: this.location.area.startsWith('pourashava_') ? this.location.area.split('_')[1] : null,
            village_id: this.location.village_id || null,
          },
          payment_method: this.paymentMethod,
          expected_total: this.grandTotal,
          notes: 'Ecommerce',
          items: this.cartItems,
          billing: {
            name: this.form.name,
            phone: this.form.mobile,
          }
        };
        if (this.deliveryMethod === 'pickup') {
          payload.pickup_point_id = this.pickupPointId;
        } else {
          const addressParts = this.addressFields
            .map(field => field.options.find(o => String(o.value || o.id) === String(this.location[field.key]))?.name)
            .filter(Boolean).reverse();
          payload.billing.address = [this.form.address, ...addressParts].join(', ');
        }
        const hasPackage = this.cartItems.some(item => item.product?.catalog_type === 'package');
        if (['cod', 'membership', 'points'].includes(this.paymentMethod) || hasPackage) {
          if (!['cod', 'membership', 'points'].includes(this.paymentMethod)) { toast.error('Select Cash on Delivery, Membership Account or Membership Points.'); return; }
          const requestFields = [this.loginUser?.id, payload.billing, payload.shipping_charge, payload.payment_method, payload.expected_total, payload.point_value,
            payload.items.map(item => [item.product_id, item.quantity]).sort((a, b) => a[0] - b[0])];
          if (payload.pickup_point_id) requestFields.push(payload.pickup_point_id, payload.location);
          const fingerprint = JSON.stringify(requestFields);
          let pending;
          try { pending = JSON.parse(sessionStorage.getItem('ecommerce_checkout_request')); } catch (_) { pending = null; }
          if (!pending || pending.fingerprint !== fingerprint) {
            pending = { fingerprint, key: crypto.randomUUID() };
            sessionStorage.setItem('ecommerce_checkout_request', JSON.stringify(pending));
          }
          payload.request_key = pending.key;
        }
        const response = await axios.post(hasPackage ? '/api/package-checkout' : '/api/order', payload);

        if (response.data.success) {

			    toast.success(`Order placed! Order No: ${response.data.order_no}`);

          await this.clearCartAfterOrder();
          await this.$store.dispatch('auth/fetchUser');
          sessionStorage.removeItem('ecommerce_checkout_request');

          if (response.data.redirect) {
            window.location.href = response.data.redirect;
          } else {
            this.$router.push(`/order-success/${response.data.order_no}`);
          }
        } else {
          	toast.error(response.data.message || "Failed to place order.");
        }
      } catch (error) {
        const pickupError = error.response?.data?.errors?.pickup_point_id?.[0];
        toast.error(pickupError || error.response?.data?.message || "Server error, try again.");
        if (pickupError) this.loadPickupPoints();
        if(error.response?.status === 422) await this.$store.dispatch('cart/fetchCart');
      } finally {
        this.placingOrder = false;
      }
    }
  },
  components: { Header, Footer }
};
</script>

<style scoped>
/* optional: smooth shadow hover */
.checkout-page .shadow-sm:hover {
  box-shadow: 0 4px 16px rgba(0,0,0,0.1);
}
</style>

<style>
.checkout-payment-popup.swal2-popup { border-radius: 18px; font-family: inherit; }
.checkout-payment-popup .swal2-title { font-size: 24px; line-height: 1.3; }
.checkout-payment-popup .swal2-html-container { font-size: 15px; line-height: 1.65; }
.checkout-payment-popup .swal2-actions { gap: 10px; width: 100%; }
.checkout-payment-popup .swal2-styled { border-radius: 9px; font-size: 14px; padding: 12px 18px; }
</style>
