<template>
  <div class="auth-roles" role="radiogroup" :aria-label="$t('authWhoAreYou')">
    <label
      v-for="option in options"
      :key="option.value"
      class="auth-role"
      :class="{ 'is-selected': modelValue === option.value }"
    >
      <input
        type="radio"
        class="auth-role__input"
        :name="name"
        :value="option.value"
        :checked="modelValue === option.value"
        @change="$emit('update:modelValue', option.value)"
      />
      <span class="auth-role__icon" aria-hidden="true"><i :class="['fa-solid', option.icon]"></i></span>
      <span class="auth-role__body">
        <span class="auth-role__title">{{ $t(option.titleKey) }}</span>
        <span class="auth-role__desc">{{ $t(option.descKey) }}</span>
      </span>
      <span class="auth-role__check" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
    </label>
  </div>
</template>

<script setup>
defineProps({
  modelValue: { type: String, default: "" },
  name: { type: String, default: "account-role" },
});

defineEmits(["update:modelValue"]);

const options = [
  { value: "customer", icon: "fa-user", titleKey: "customer", descKey: "authRoleCustomerDesc" },
  { value: "shop_owner", icon: "fa-store", titleKey: "shopOwner", descKey: "authRoleOwnerDesc" },
];
</script>
