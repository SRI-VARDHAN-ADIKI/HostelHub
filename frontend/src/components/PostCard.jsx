export default function PostCard({ post }) {
  // Assuming the backend returns the image_url as 'uploads/filename.ext'
  const imageUrl = `http://localhost:8000/${post.image_url}`;

  return (
    <article className="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
      <div className="p-4 flex items-center justify-between">
        <div className="flex items-center space-x-3">
          <div className="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-semibold text-sm">
            {post.username.charAt(0).toUpperCase()}
          </div>
          <span className="font-semibold text-gray-900 text-sm">{post.username}</span>
        </div>
        <span className="text-xs text-gray-500">{post.time_ago}</span>
      </div>
      
      <div className="w-full aspect-square bg-gray-100 relative">
        <img 
          src={imageUrl} 
          alt="Post" 
          className="absolute inset-0 w-full h-full object-cover"
          loading="lazy"
        />
      </div>

      {post.caption && (
        <div className="p-4">
          <p className="text-sm text-gray-800">
            <span className="font-semibold mr-2">{post.username}</span>
            {post.caption}
          </p>
        </div>
      )}
    </article>
  );
}
