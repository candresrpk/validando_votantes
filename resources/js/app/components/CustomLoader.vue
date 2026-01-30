<template>
  <div class="loader-wrapper">
    <div class="loader-container">
      <div class="loader">
        <div class="circle yellow"></div>
        <div class="circle blue"></div>
        <div class="circle red"></div>
      </div>
      <p class="font-bold text-gray-700 text-lg">Procesando...</p>
    </div>
  </div>
</template>

<script setup>
</script>

<style scoped>
.loader-wrapper {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(247, 247, 247, 0.8);
  z-index: 9999;
  display: flex;
  justify-content: center;
}

.loader-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.loader {
  display: flex;
  gap: 10px;
  margin-bottom: 10px;
}

.circle {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  animation: bounce 1.5s infinite ease-in-out;
}

.circle.yellow {
  background-color: #FFD700;
  animation-delay: 0s;
}

.circle.blue {
  background-color: #0033A0;
  animation-delay: 0.2s;
}

.circle.red {
  background-color: #CE1126;
  animation-delay: 0.4s;
}

@keyframes bounce {
  0%, 80%, 100% {
    transform: scale(0);
  }
  40% {
    transform: scale(1);
  }
}

.text {
  font-size: 14px;
  color: #555;
}
</style>
