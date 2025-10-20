<template>
  <div class="flex min-h-screen bg-gray-100">
    <sideBarTreasury />

    <!-- Main Content -->
    <div class="flex-1 overflow-y-auto">
      <router-view />
    </div>
  </div>
</template>

<script setup>
import sideBarTreasury from '@/layouts/sideBarTreasury.vue'
</script>
