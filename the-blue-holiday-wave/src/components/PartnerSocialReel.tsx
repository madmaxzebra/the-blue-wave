import './PartnerSocialReel.css'

export type PartnerSocialReelData = {
  platform: 'instagram' | 'facebook'
  /** Instagram reel shortcode, or full Facebook video URL */
  postRef: string
  watchUrl: string
  credit?: string
}

function embedSrc(reel: PartnerSocialReelData): string {
  if (reel.platform === 'instagram') {
    const id = reel.postRef.replace(/^\/+|\/+$/g, '')
    return `https://www.instagram.com/reel/${id}/embed`
  }
  return `https://www.facebook.com/plugins/video.php?height=500&href=${encodeURIComponent(reel.postRef)}&show_text=false&width=500`
}

type Props = {
  reel: PartnerSocialReelData
  partnerName: string
}

export function PartnerSocialReel({ reel, partnerName }: Props) {
  const title = `${partnerName} on ${reel.platform === 'instagram' ? 'Instagram' : 'Facebook'}`

  return (
    <aside className="partner-reel" aria-label={`Social video for ${partnerName}`}>
      {reel.credit ? <p className="partner-reel__credit">{reel.credit}</p> : null}
      <div className="partner-reel__frame">
        <iframe
          src={embedSrc(reel)}
          title={title}
          loading="lazy"
          allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
          allowFullScreen
        />
      </div>
      <p className="partner-reel__link-wrap">
        <a
          className="partner-reel__link"
          href={reel.watchUrl}
          target="_blank"
          rel="noopener noreferrer"
        >
          Watch on {reel.platform === 'instagram' ? 'Instagram' : 'Facebook'} ↗
        </a>
      </p>
    </aside>
  )
}