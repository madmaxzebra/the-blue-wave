import { PartnerDetailPage } from '../components/PartnerDetailPage'
import { getTastePartner } from '../data/tastePartners'

export function TastePartnerPage() {
  return (
    <PartnerDetailPage
      listPath="/taste"
      listLabel="Restaurants & bars"
      partnerKind="Restaurant & bar partner"
      noun="restaurant or bar"
      getPartner={getTastePartner}
    />
  )
}
