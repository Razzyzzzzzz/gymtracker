import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import { useWorkout } from './stores/workout'
import './style.css'
const app = createApp(App); app.use(createPinia()); app.use(router)
const w = useWorkout(); window.addEventListener('online', () => w.sync()); w.sync()
app.mount('#app')
