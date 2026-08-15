import type { VariantProps } from "class-variance-authority"
import { cva } from "class-variance-authority"

export { default as Alert } from "./Alert.vue"
export { default as AlertDescription } from "./AlertDescription.vue"
export { default as AlertTitle } from "./AlertTitle.vue"

export const alertVariants = cva(
  "relative w-full rounded-lg border px-4 py-3 text-sm grid has-[>svg]:grid-cols-[calc(var(--spacing)*4)_1fr] grid-cols-[0_1fr] has-[>svg]:gap-x-3 gap-y-0.5 items-start [&>svg]:size-4 [&>svg]:translate-y-0.5 [&>svg]:text-current",
  {
    variants: {
      variant: {
        default: "bg-card text-card-foreground",
        destructive:
          "text-destructive bg-card [&>svg]:text-current *:data-[slot=alert-description]:text-destructive/90",
        info: "border-blue-500/30 bg-blue-500/15 text-blue-700 dark:text-blue-300",
        success: "border-green-500/30 bg-green-500/15 text-green-700 dark:text-green-300",
        warning: "border-amber-500/35 bg-amber-500/15 text-amber-700 dark:text-amber-300",
        danger: "border-red-500/30 bg-red-500/15 text-red-700 dark:text-red-300",
        info_purple: "border-purple-500/30 bg-purple-500/15 text-purple-700 dark:text-purple-300",
      },
    },
    defaultVariants: {
      variant: "default",
    },
  },
)

export type AlertVariants = VariantProps<typeof alertVariants>
