<script setup>
import { Link, Head, useForm, usePage } from '@inertiajs/vue3'
import Layout from "@/Layouts/Layout.vue"
import { Button } from '@/Components/ui/button'
import { Card } from '@/Components/ui/card'
import { Alert } from '@/Components/ui/alert'
import { User, Info, LogIn, AlertCircle } from '@lucide/vue'

defineOptions({ layout: Layout })

// Use Inertia form for proper CSRF handling
const form = useForm({})
const page = usePage()

const handleLogin = () => {
  form.post(route('auth.login.redirect'))
}
</script>

<template>
  <Head title="Login" />
  
  <div class="min-h-screen bg-background flex items-center justify-center p-4 lg:p-8">
    <!-- Desktop: Two-column layout -->
    <div class="w-full max-w-6xl lg:grid lg:grid-cols-2 lg:gap-12 lg:items-center">
      <!-- Left side: Brand/Welcome (hidden on mobile) -->
      <div class="hidden lg:block space-y-8">
        <div class="space-y-6">
          <div class="space-y-4">
            <h1 class="text-5xl font-bold text-foreground leading-tight">
              Welcome to<br />
              <span class="text-blue-600 dark:text-blue-400">Seat Reservation</span>
            </h1>
            <p class="text-xl text-muted-foreground leading-relaxed">
              Get your Priority Access Tickets for Eurofurence Events here
            </p>
          </div>
        </div>
      </div>
      
      <!-- Right side: Login form -->
      <div class="w-full max-w-md mx-auto lg:max-w-none space-y-8">
        <!-- Mobile Brand Section -->
        <div class="text-center lg:hidden">
          <h1 class="text-3xl font-bold text-foreground mb-2">Seat Reservation</h1>
          <p class="text-muted-foreground">Get your Priority Access Tickets for Eurofurence Events here</p>
        </div>
        
        <!-- Login Card -->
        <Card class="p-6 lg:p-8 space-y-6">
          <!-- Error Message -->
          <Alert v-if="page.props.flash?.error" variant="danger">
            <AlertCircle class="h-4 w-4" />
            <div>
              {{ page.props.flash.error }}
            </div>
          </Alert>

          <!-- Welcome Message -->
          <div class="flex items-start space-x-3 p-4 rounded-lg border border-blue-500/30 bg-blue-500/15 text-blue-700 dark:text-blue-300">
            <User class="h-5 w-5 mt-0.5" />
            <div>
              <h3 class="font-medium">Welcome</h3>
              <p class="text-sm">Click below to sign in securely</p>
            </div>
          </div>
          
          <!-- Login Button -->
          <Button 
            size="lg" 
            class="w-full"
            @click="handleLogin"
            :disabled="form.processing"
          >
            <LogIn class="mr-2 h-4 w-4" />
            {{ form.processing ? 'Signing In...' : 'Sign In' }}
          </Button>
          
          <!-- Info Notice -->
          <Alert variant="info">
            <Info class="h-4 w-4" />
            <div>
              You'll be redirected to a secure login page
            </div>
          </Alert>
        </Card>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Additional styles can be added here if needed */
</style>