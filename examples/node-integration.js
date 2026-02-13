/**
 * Example: Direct Node.js integration with OpenAI
 */

const OpenAI = require('openai');
const { ToonEncoder } = require('../src/toon-encoder.js');

const openai = new OpenAI({ apiKey: process.env.OPENAI_API_KEY });

async function analyzeDataWithToon(data) {
  // Convert data to TOON format
  const jsonStr = JSON.stringify(data);
  const toonStr = ToonEncoder.encode(data);

  // Show savings
  const stats = ToonEncoder.getStats(jsonStr, toonStr);
  console.log(`Token savings: ${stats.savings.percent}`);

  // Send to LLM with TOON format
  const response = await openai.chat.completions.create({
    model: 'gpt-4o-mini',
    messages: [
      {
        role: 'system',
        content: `You analyze data. Data is in TOON format: [headers] define columns, followed by comma-separated rows.`
      },
      {
        role: 'user',
        content: `Analyze this data:\n${toonStr}`
      }
    ]
  });

  console.log('Response:', response.choices[0].message.content);
  console.log('Actual tokens used:', response.usage.prompt_tokens);

  return response;
}

// Example usage
const products = [
  { id: 1, name: 'Laptop', price: 999, category: 'electronics' },
  { id: 2, name: 'Mouse', price: 29, category: 'electronics' },
  { id: 3, name: 'Keyboard', price: 79, category: 'electronics' },
];

analyzeDataWithToon(products);
