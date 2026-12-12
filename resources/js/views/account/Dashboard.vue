<template>
  <div class="account-dashboard-wrapper">
    <div v-if="isLoggedIn" class="dashboard-content">
      <div class="welcome-header">
        <h2 class="welcome-title">Welcome back, <span class="text-custom-primary">{{ user.name }}</span>! 👋</h2>
        <p class="text-muted">Manage your profile, orders, and preferences from your personal dashboard.</p>
      </div>

      <div v-if="referral" class="card premium-card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
          <h5 class="fw-bold">Share your referral link</h5>
          <p class="text-muted">Referral ID: <strong>{{ referral.ref }}</strong></p>
          <div class="d-flex flex-wrap" style="gap: 10px">
            <input ref="referralLinkInput" :value="referralLink" readonly aria-label="Your referral link" class="form-control" style="flex: 1 1 240px; min-width: 0" />
            <button type="button" class="btn btn-primary" @click="copyReferralLink">Copy Link</button>
            <button type="button" class="btn btn-outline-primary" :aria-expanded="shareOpen" aria-controls="referral-share-options" @click="shareOpen = !shareOpen"><i class="fas fa-share-alt mr-1" aria-hidden="true"></i> Share</button>
          </div>
          <div v-if="shareOpen" id="referral-share-options" class="referral-share-options mt-3" aria-label="Share referral link">
            <a :href="shareUrls.whatsapp" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success"><i class="fab fa-whatsapp mr-1" aria-hidden="true"></i> WhatsApp</a>
            <a :href="shareUrls.facebook" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary"><i class="fab fa-facebook mr-1" aria-hidden="true"></i> Facebook</a>
            <button type="button" class="btn btn-outline-primary" @click="nativeShare(true)"><i class="fab fa-facebook-messenger mr-1" aria-hidden="true"></i> Messenger</button>
            <a :href="shareUrls.telegram" target="_blank" rel="noopener noreferrer" class="btn btn-outline-info"><i class="fab fa-telegram mr-1" aria-hidden="true"></i> Telegram</a>
            <button v-if="canNativeShare" type="button" class="btn btn-outline-secondary" @click="nativeShare(false)">More apps…</button>
          </div>
          <p v-if="shareMessage" class="small mt-2 mb-0" role="status">{{ shareMessage }} <a v-if="messengerFallback" href="https://www.messenger.com/" target="_blank" rel="noopener noreferrer">Open Messenger</a></p>
          <p v-if="copyMessage" class="small mt-2 mb-0" role="status">{{ copyMessage }}</p>
        </div>
      </div>

      <div class="row">
        <div class="col-md-6 mb-4">
          <div class="card premium-card shadow-sm border-0 h-100 bg-dark text-white member-card-bg">
            <div class="card-body p-4">
              <h5 class="fw-bold mb-3">Membership Card</h5>
              <template v-if="user.membership_card">
                <p class="fs-4 fw-bold letter-spacing-1">{{ formatCardNumber(user.membership_card.card_number) }}</p>
                <dl class="row mt-3 mb-0">
                  <dt class="col-5">Card Holder</dt><dd class="col-7">{{ user.membership_card.holder_name }}</dd>
                  <dt class="col-5">Member ID</dt><dd class="col-7">{{ user.membership_card.member_no || '—' }}</dd>
                  <dt class="col-5">Status</dt><dd class="col-7">{{ user.membership_card.status }}</dd>
                  <dt class="col-5">Branch</dt><dd class="col-7">{{ user.membership_card.branch || '—' }}</dd>
                  <dt class="col-5">Issued On</dt><dd class="col-7">{{ user.membership_card.issued_at || '—' }}</dd>
                  <dt class="col-5">Card Fee</dt><dd class="col-7">৳ {{ Number(user.membership_card.fee).toLocaleString() }} · {{ user.membership_card.fee_status }}</dd>
                  <dt class="col-5">Printed On</dt><dd class="col-7">{{ user.membership_card.printed_at || 'Not printed yet' }}</dd>
                </dl>
              </template>
              <p v-else class="mt-3">কার্ড ইস্যু হয়নি / Card not issued yet.</p>
            </div>
          </div>
        </div>
        <div class="col-md-6 mb-4">
          <div class="card premium-card shadow-sm border-0 h-100 bg-custom-primary text-white">
            <div class="card-body p-4">
              <h5 class="fw-bold mb-3">Shomriddhi Savings</h5>
              <template v-if="user.savings">
                <p class="mb-2">Account: {{ user.savings.account_number }}</p>
                <span class="d-block small">Available Balance</span>
                <p class="fs-2 fw-bold">৳ {{ Number(user.savings.available_balance).toLocaleString() }}</p>
                <p>Total Balance: ৳ {{ Number(user.savings.balance).toLocaleString() }}</p>
                <router-link :to="{ name: 'products' }" class="btn btn-light">Shop Products</router-link>
              </template>
              <p v-else>No active savings account is available.</p>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-md-12">
          <div class="card premium-card shadow-sm border-0">
            <div class="card-header bg-white border-0 pt-4 pb-0">
              <h5 class="card-title mb-0 fw-bold"><i class="fas fa-user-circle me-2 text-custom-primary"></i> Personal Information</h5>
            </div>
            <div class="card-body">
              <div class="row info-grid">
                <div class="col-md-6 mb-3 px-2">
                  <div class="info-item h-100">
                    <span class="info-label text-muted d-block small text-uppercase fw-bold mb-1">Full Name</span>
                    <span class="info-value fs-5">{{ user.name }}</span>
                  </div>
                </div>
                <div class="col-md-6 mb-3 px-2">
                  <div class="info-item h-100">
                    <span class="info-label text-muted d-block small text-uppercase fw-bold mb-1">Email Address</span>
                    <span class="info-value fs-5">{{ user.email || 'Not Provided' }}</span>
                  </div>
                </div>
                <div class="col-md-6 mb-3 px-2">
                  <div class="info-item h-100">
                    <span class="info-label text-muted d-block small text-uppercase fw-bold mb-1">Mobile Number</span>
                    <span class="info-value fs-5">{{ user.mobile_no || 'Not Provided' }}</span>
                  </div>
                </div>
                <div class="col-md-6 mb-3 px-2">
                  <div class="info-item h-100">
                    <span class="info-label text-muted d-block small text-uppercase fw-bold mb-1">Member Number</span>
                    <span class="info-value fs-5"><span class="badge bg-custom-primary rounded-pill px-3">{{ user.member_no || 'N/A' }}</span></span>
                  </div>
                </div>
                <div class="col-md-12 mb-3 px-2">
                  <div class="info-item h-100">
                    <span class="info-label text-muted d-block small text-uppercase fw-bold mb-1">Shipping Address</span>
                    <span class="info-value fs-5">{{ user.address || 'No address provided yet. Update your profile to add one.' }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <div v-else class="text-center py-5">
      <div class="spinner-border text-custom-primary" role="status" v-if="loading">
        <span class="visually-hidden">Loading...</span>
      </div>
      <p v-else class="text-muted fs-5 mt-3">Please log in to access your account dashboard.</p>
    </div>
  </div>
</template>

<script>
import { mapState, mapGetters, mapActions } from 'vuex';

export default {
  name: "Dashboard",

  data() { return { copyMessage: '', shareOpen: false, shareMessage: '', messengerFallback: false, canNativeShare: typeof navigator.share === 'function' }; },
  computed: {
    shareText() { return 'Join Tori International using my referral link.'; },
    shareUrls() {
      const url = encodeURIComponent(this.referralLink), text = encodeURIComponent(this.shareText);
      return {
        whatsapp: 'https://wa.me/?text=' + encodeURIComponent(this.shareText + '\n' + this.referralLink),
        facebook: 'https://www.facebook.com/sharer/sharer.php?u=' + url,
        telegram: 'https://t.me/share/url?url=' + url + '&text=' + text,
      };
    },
    referral() {
      if (!this.user || Number(this.user.status) !== 1) return null;
      const agent = this.user.membership_agent;
      if (agent?.status === 'Active' && (agent.agent_code || this.user.member_no)) {
        return { type: 'membership_agent', ref: agent.agent_code || this.user.member_no };
      }
      return this.user.type === 'Customer' && this.user.member_no
        ? { type: 'member', ref: this.user.member_no }
        : null;
    },
    referralLink() { return new URL(this.$router.resolve({ name: 'register', query: this.referral }).href, window.location.origin).href; },
    ...mapState('auth', ['user', 'loading']),
    ...mapGetters('auth', ['isLoggedIn']),
  },

  mounted() {
    this.fetchUser();
  },

  methods: {
    ...mapActions('auth', ['fetchUser']),
    async nativeShare(messenger = false) {
      this.shareMessage = '';
      this.messengerFallback = false;
      if (this.canNativeShare) {
        try {
          await navigator.share({ title: 'Tori International Referral', text: this.shareText, url: this.referralLink });
          return;
        } catch (error) { if (error.name === 'AbortError') return; }
      }
      this.messengerFallback = messenger;
      this.shareMessage = messenger ? 'Use Copy Link, then paste the link into your Messenger chat.' : 'Sharing is unavailable here. Please use Copy Link.';
    },
    async copyReferralLink() {
      try {
        if (navigator.clipboard?.writeText) await navigator.clipboard.writeText(this.referralLink);
        else {
          this.$refs.referralLinkInput.select();
          if (!document.execCommand('copy')) throw new Error('Copy unavailable');
        }
        this.copyMessage = 'Referral link copied. You can now share it.';
      } catch { this.copyMessage = 'Please select and copy the link manually.'; }
    },
    formatCardNumber(num) {
      if (!num) return '';
      return num.toString().match(/.{1,4}/g)?.join(' ') || num;
    }
  }
};
</script>

<style scoped>
.referral-share-options { display: flex; flex-wrap: wrap; gap: 10px; }
.referral-share-options .btn { flex: 1 1 130px; }
.letter-spacing-1 {
  letter-spacing: 2px;
}
.bg-shape {
  position: absolute;
  top: -50px;
  right: -50px;
  width: 150px;
  height: 150px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 50%;
}
.member-card-bg {
  background: linear-gradient(135deg, #2b2b2b 0%, #1a1a1a 100%);
}
.z-index-1 {
  z-index: 1;
}
.account-dashboard-wrapper {
  animation: fadeIn 0.4s ease-in-out;
}

.welcome-title {
  font-weight: 700;
  font-size: 2rem;
  color: #2c3e50;
}

.premium-card {
  border-radius: 16px;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  overflow: hidden;
}

.premium-card:hover {
  box-shadow: 0 10px 30px rgba(0,0,0,0.08) !important;
}

.info-grid {
  padding: 10px;
}

.info-item {
  padding: 15px;
  background-color: #f8f9fa;
  border-radius: 12px;
  transition: background-color 0.2s ease;
}

.info-item:hover {
  background-color: #f1f3f5;
}

.info-value {
  color: #343a40;
  font-weight: 500;
  word-break: break-word;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>

<style scoped>
.text-custom-primary { color: var(--primary-color) !important; }
.bg-custom-primary { background-color: var(--primary-color) !important; color: #fff; }
</style>
