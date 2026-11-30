# Account Recovery

Password reset uses Laravel’s reset broker and generic response text. Invitation tokens and recovery codes are not returned by ordinary resources. Real email delivery depends on the configured mail transport; local log delivery is not proof of production delivery.
